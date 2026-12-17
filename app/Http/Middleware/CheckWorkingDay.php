<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Setting;
use App\Models\Holiday;

/**
 * CheckWorkingDay Middleware
 * 
 * Restricts mutation submissions based on:
 * - Holidays (from holidays table)
 * - Allowed days (configurable via Settings)
 * - Working hours (if enabled in Settings)
 */
class CheckWorkingDay
{
    public function handle(Request $request, Closure $next): Response
    {
        $now = now();
        $today = $now->format('Y-m-d');
        $dayOfWeek = $now->dayOfWeek; // 0 = Sunday, 1 = Monday, ..., 6 = Saturday

        // Check if today is a holiday
        if (Holiday::isHoliday($today)) {
            $holidayName = Holiday::getDescription($today);
            return $this->closed($request, "Layanan tidak tersedia hari ini: {$holidayName}.", 'error');
        }

        // Get allowed days from settings
        $allowedDays = Setting::getAllowedDays();

        // Day names for error message
        $dayNames = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu'
        ];

        if (!in_array($dayOfWeek, $allowedDays)) {
            $allowedDayNames = array_map(fn($d) => $dayNames[$d], $allowedDays);

            // Friendly formatted message
            $msg = "Mohon maaf, layanan ini sedang tutup sementara.\n\nLayanan hanya tersedia pada hari:\n📅 " . implode(', ', $allowedDayNames);

            if (Setting::isHourRestrictionEnabled()) {
                $startTime = Setting::get('working_hours_start', '08:00');
                $endTime = Setting::get('working_hours_end', '16:00');
                $msg .= "\n⏰ Pukul {$startTime} - {$endTime} WIB";
            }

            return $this->closed($request, $msg);
        }

        // Check working hours if enabled
        if (Setting::isHourRestrictionEnabled()) {
            $startTime = Setting::get('working_hours_start', '08:00');
            $endTime = Setting::get('working_hours_end', '16:00');
            $currentTime = $now->format('H:i');

            if ($currentTime < $startTime || $currentTime > $endTime) {
                // Ensure allowedDayNames is available for this scope too
                if (!isset($allowedDayNames)) {
                    $allowedDayNames = array_map(fn($d) => $dayNames[$d], $allowedDays);
                }
                $daysString = implode(', ', $allowedDayNames);

                return $this->closed($request, "Mohon maaf, layanan ini sedang tutup sementara.\n\nSilakan akses kembali pada hari kerja:\n🕗 {$daysString}\n⏰ Pukul {$startTime} - {$endTime} WIB.");
            }
        }

        return $next($request);
    }

    private function closed(Request $request, string $message, string $key = 'working_hours'): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'code' => 'service_closed',
                'message' => $message,
            ], 403);
        }

        return back()->with($key, $message)->withInput();
    }
}
