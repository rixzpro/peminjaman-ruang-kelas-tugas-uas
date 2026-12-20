<?php

namespace App\Services;

use App\Models\CourseSchedule;
use App\Models\Room;

/**
 * Impor jadwal kuliah dari CSV.
 *
 * Aturan penting: satu baris rusak tidak boleh menggagalkan seluruh berkas.
 * Baris yang lolos masuk, baris yang gagal dilaporkan beserta nomor barisnya
 * supaya admin bisa memperbaiki sumbernya.
 */
class ScheduleImportService
{
    public function __construct(private AvailabilityService $availability) {}

    /**
     * @return array{total:int,imported:int,rows:array<int,array{line:int,status:string,message:?string}>}
     */
    public function import(string $csv, string $semester = '2026-1', string $source = 'baak'): array
    {
        $lines = preg_split("/\r\n|\n|\r/", trim($csv));
        $header = str_getcsv(array_shift($lines) ?? '');

        $expected = ['course_code', 'course_name', 'lecturer', 'day_of_week', 'start_time', 'end_time', 'room_code'];
        $map = $this->headerMap($header, $expected);

        $result = ['total' => 0, 'imported' => 0, 'rows' => []];

        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $result['total']++;
            $lineNo = $index + 2;                 // +1 header, +1 karena index mulai 0
            $cols = str_getcsv($line);

            if ($map === null) {
                $result['rows'][] = ['line' => $lineNo, 'status' => 'gagal',
                    'message' => 'Header CSV tidak sesuai. Butuh kolom: '.implode(',', $expected)];

                continue;
            }

            $row = [];
            foreach ($map as $field => $pos) {
                $row[$field] = trim($cols[$pos] ?? '');
            }

            $error = $this->validateRow($row);
            if ($error !== null) {
                $result['rows'][] = ['line' => $lineNo, 'status' => 'gagal', 'message' => $error];

                continue;
            }

            $room = Room::query()->where('code', $row['room_code'])->first();

            CourseSchedule::create([
                'room_id' => $room->id,
                'course_code' => $row['course_code'],
                'course_name' => $row['course_name'],
                'lecturer' => $row['lecturer'] !== '' ? $row['lecturer'] : null,
                'day_of_week' => (int) $row['day_of_week'],
                'start_time' => $row['start_time'].':00',
                'end_time' => $row['end_time'].':00',
                'semester' => $semester,
                'source' => $source,
            ]);

            $result['imported']++;
            $result['rows'][] = ['line' => $lineNo, 'status' => 'masuk', 'message' => null];
        }

        return $result;
    }

    /** @return array<string,int>|null */
    private function headerMap(array $header, array $expected): ?array
    {
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
        $map = [];

        foreach ($expected as $field) {
            $pos = array_search($field, $header, true);
            if ($pos === false) {
                return null;
            }
            $map[$field] = $pos;
        }

        return $map;
    }

    private function validateRow(array $row): ?string
    {
        if ($row['course_code'] === '') {
            return 'course_code kosong';
        }
        if ($row['course_name'] === '') {
            return 'course_name kosong';
        }

        $day = (int) $row['day_of_week'];
        if ($day < 1 || $day > 7) {
            return 'day_of_week harus 1-7, ditemukan "'.$row['day_of_week'].'"';
        }

        foreach (['start_time', 'end_time'] as $field) {
            if (! preg_match('/^\d{1,2}:\d{2}$/', $row[$field])) {
                return $field.' harus berformat HH:MM, ditemukan "'.$row[$field].'"';
            }

            [$h, $m] = array_map('intval', explode(':', $row[$field]));
            if ($h > 23 || $m > 59) {
                return $field.' bukan jam yang valid (HH:MM 00:00-23:59), ditemukan "'.$row[$field].'"';
            }
        }

        $start = \App\Models\Booking::toMinutes($row['start_time'].':00');
        $end = \App\Models\Booking::toMinutes($row['end_time'].':00');

        if ($end <= $start) {
            return 'end_time harus setelah start_time';
        }

        if ($start < AvailabilityService::OPEN_MINUTES || $end > AvailabilityService::CLOSE_MINUTES) {
            return 'jam di luar jam operasional 08.00-18.00';
        }

        if (! Room::query()->where('code', $row['room_code'])->exists()) {
            return 'room_code "'.$row['room_code'].'" tidak dikenal';
        }

        return null;
    }
}