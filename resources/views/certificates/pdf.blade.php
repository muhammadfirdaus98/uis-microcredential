<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $serialNo }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: "{{ $font }}"; color: #000; }
        div, img { position: absolute; line-height: 1; white-space: nowrap; }
        .center { left: 0; width: {{ $width }}pt; text-align: center; }
    </style>
</head>
<body>
    <img src="{{ $background }}" alt="" style="left: 0; top: 0; width: {{ $width }}pt; height: {{ $height }}pt">

    <div class="center" style="top: {{ $nameTop - $nameSize / 2 }}pt; font-size: {{ $nameSize }}pt; font-weight: bold">{{ $name }}</div>

    @foreach (['MICRO-CREDENTIAL', ...$titleLines] as $line)
        <div class="center" style="top: {{ $titleTop - $titleSize / 2 + $loop->index * $titleSize * 1.06 }}pt; font-size: {{ $titleSize }}pt; font-weight: bold; color: {{ $titleColor }}">{{ $line }}</div>
    @endforeach

    <div class="center" style="top: {{ $titleTop + (count($titleLines) + 0.85) * $titleSize * 1.06 }}pt; font-size: 13pt">{{ $date }}</div>

    @if ($qr)
        <img src="{{ $qr }}" alt="" style="left: {{ $qrLeft }}pt; top: {{ $qrTop }}pt; width: 62pt; height: 62pt">
    @endif
    <div style="left: {{ $qrLeft }}pt; top: {{ $qrTop + 68 }}pt; font-size: 9.5pt">No. {{ $serialNo }}</div>
    <div style="left: {{ $qrLeft }}pt; top: {{ $qrTop + 80 }}pt; font-size: 8pt; color: #444">{{ $qr ? 'Scan to check this certificate, or use code' : 'Check this certificate with code' }} {{ $code }}</div>

    @if ($isSample)
        <div class="center" style="top: 250pt; font-size: 110pt; font-weight: bold; color: #c00; opacity: .16">SAMPLE</div>
    @endif
</body>
</html>
