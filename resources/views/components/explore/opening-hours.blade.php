@props(['hours' => null])
@php
    $days = ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'];
@endphp
@if(is_array($hours) && count($hours) > 0)
    <dl class="space-y-3 text-sm">
        @foreach($hours as $day => $schedule)
            @php
                $display = null;
                if (is_string($schedule)) {
                    $display = $schedule;
                } elseif (is_array($schedule)) {
                    if (isset($schedule['open'], $schedule['close']) && is_string($schedule['open']) && is_string($schedule['close'])) {
                        $display = $schedule['open'].' – '.$schedule['close'];
                    } elseif (array_is_list($schedule) && count($schedule) === 2 && is_string($schedule[0]) && is_string($schedule[1])) {
                        $display = implode(' – ', $schedule);
                    }
                }
            @endphp
            <div class="flex flex-wrap justify-between gap-2"><dt class="font-medium">{{ $days[$day] ?? (is_string($day) ? ucfirst($day) : 'Jadwal') }}</dt><dd class="text-ink/65">{{ $display ?? 'Silakan konfirmasi dengan pengelola' }}</dd></div>
        @endforeach
    </dl>
@else
    <p class="text-sm leading-7 text-ink/65">Belum tersedia. Konfirmasi jadwal dengan pengelola sebelum berkunjung.</p>
@endif
