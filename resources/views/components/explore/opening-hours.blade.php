@props(['hours' => null])
@php
    $days = ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'];
    $hours = \App\Http\AdminCatalog::normalizeOpeningHours($hours);
@endphp
@if(count($hours) > 0)
    <dl class="es-detail__hours-list">
        @foreach($days as $day => $label)
            @php
                $schedule = $hours[$day] ?? null;
                $display = $schedule === null
                    ? 'Silakan konfirmasi dengan pengelola'
                    : ($schedule['closed'] ?? false
                        ? 'Tutup'
                        : ($schedule['open'].' – '.$schedule['close']));
            @endphp
            <div class="flex justify-between gap-2"><dt class="font-medium">{{ $label }}</dt><dd class="text-ink/65">{{ $display }}</dd></div>
        @endforeach
    </dl>
@else
    <p class="text-sm leading-7 text-ink/65">Belum tersedia. Konfirmasi jadwal dengan pengelola sebelum berkunjung.</p>
@endif
