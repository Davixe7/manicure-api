<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    private const WORK_START = '09:00';
    private const WORK_END = '18:00';
    private const SLOT_STEP_MINUTES = 30;

    public function availability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
        ]);

        $service = Service::query()
            ->where('id', $validated['service_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'])->startOfDay();

        // Domingo cerrado (0 = domingo en Carbon)
        if ($date->dayOfWeek === Carbon::SUNDAY) {
            return response()->json([
                'date' => $validated['date'],
                'service_id' => $service->id,
                'duration_minutes' => $service->duration_minutes,
                'slots' => [],
            ]);
        }

        $slots = $this->calculateAvailableSlots(
            $validated['date'],
            $service->duration_minutes
        );

        return response()->json([
            'date' => $validated['date'],
            'service_id' => $service->id,
            'duration_minutes' => $service->duration_minutes,
            'slots' => $slots,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'design_id' => ['nullable', 'integer', 'exists:designs,id'],
            'client_name' => ['required', 'string', 'max:150'],
            'client_phone' => ['required', 'string', 'max:40'],
            'client_email' => ['nullable', 'email', 'max:150'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service = Service::query()
            ->where('id', $validated['service_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $date = Carbon::createFromFormat('Y-m-d', $validated['appointment_date']);
        if ($date->dayOfWeek === Carbon::SUNDAY) {
            return response()->json([
                'message' => 'No hay disponibilidad los domingos.',
            ], 422);
        }

        $start = Carbon::createFromFormat('Y-m-d H:i', $validated['appointment_date'] . ' ' . $validated['start_time']);
        $end = (clone $start)->addMinutes($service->duration_minutes);

        $workStart = Carbon::createFromFormat('Y-m-d H:i', $validated['appointment_date'] . ' ' . self::WORK_START);
        $workEnd = Carbon::createFromFormat('Y-m-d H:i', $validated['appointment_date'] . ' ' . self::WORK_END);

        if ($start->lt($workStart) || $end->gt($workEnd)) {
            return response()->json([
                'message' => 'El horario seleccionado excede el horario de atención (' . self::WORK_START . ' - ' . self::WORK_END . ').',
            ], 422);
        }

        $appointment = DB::transaction(function () use ($validated, $service, $start, $end) {
            $hasOverlap = Appointment::query()
                ->where('appointment_date', $validated['appointment_date'])
                ->whereIn('status', ['pending', 'confirmed'])
                ->lockForUpdate()
                ->get()
                ->some(function (Appointment $existing) use ($start, $end, $validated) {
                    $existingStart = Carbon::createFromFormat(
                        'Y-m-d H:i:s',
                        $validated['appointment_date'] . ' ' . $this->normalizeTime($existing->start_time)
                    );
                    $existingEnd = Carbon::createFromFormat(
                        'Y-m-d H:i:s',
                        $validated['appointment_date'] . ' ' . $this->normalizeTime($existing->end_time)
                    );

                    return $start->lt($existingEnd) && $end->gt($existingStart);
                });

            if ($hasOverlap) {
                return null;
            }

            return Appointment::create([
                'service_id' => $service->id,
                'design_id' => $validated['design_id'] ?? null,
                'client_name' => $validated['client_name'],
                'client_phone' => $validated['client_phone'],
                'client_email' => $validated['client_email'] ?? null,
                'appointment_date' => $validated['appointment_date'],
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        if (! $appointment) {
            return response()->json([
                'message' => 'Ese horario ya no está disponible para la duración del servicio seleccionado.',
            ], 409);
        }

        $appointment->load(['service:id,name,base_price,duration_minutes', 'design:id,title,category']);

        return response()->json([
            'message' => 'Cita registrada con éxito.',
            'data' => $appointment,
        ], 201);
    }

    private function calculateAvailableSlots(string $dateString, int $durationMinutes): array
    {
        $cursor = Carbon::createFromFormat('Y-m-d H:i', $dateString . ' ' . self::WORK_START);
        $workEnd = Carbon::createFromFormat('Y-m-d H:i', $dateString . ' ' . self::WORK_END);

        $existingAppointments = Appointment::query()
            ->where('appointment_date', $dateString)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get()
            ->map(function (Appointment $appt) use ($dateString) {
                return [
                    'start' => Carbon::createFromFormat(
                        'Y-m-d H:i:s',
                        $dateString . ' ' . $this->normalizeTime($appt->start_time)
                    ),
                    'end' => Carbon::createFromFormat(
                        'Y-m-d H:i:s',
                        $dateString . ' ' . $this->normalizeTime($appt->end_time)
                    ),
                ];
            });

        $availableSlots = [];

        while ($cursor->copy()->addMinutes($durationMinutes)->lte($workEnd)) {
            $slotStart = $cursor->copy();
            $slotEnd = $cursor->copy()->addMinutes($durationMinutes);

            $isBusy = $existingAppointments->contains(function (array $range) use ($slotStart, $slotEnd) {
                return $slotStart->lt($range['end']) && $slotEnd->gt($range['start']);
            });

            if (! $isBusy) {
                $availableSlots[] = $slotStart->format('H:i');
            }

            $cursor->addMinutes(self::SLOT_STEP_MINUTES);
        }

        return $availableSlots;
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time . ':00' : $time;
    }
}
