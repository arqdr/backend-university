<?php

declare(strict_types=1);

const MAX_DRAWER_NUM = 2097151; // 21 бит: 0..20

function decodeFigure(int $num): array
{
    $shapes = ['Прямоугольник', 'Эллипс', 'Треугольник', 'Ромб'];
    $colors = ['red', 'green', 'blue', 'orange', 'purple', 'gold', 'teal', 'gray'];

    $shapeCode = $num & 0b11;            // биты 0-1
    $colorCode = ($num >> 2) & 0b111;    // биты 2-4
    $widthCode = ($num >> 5) & 0xFF;     // биты 5-12
    $heightCode = ($num >> 13) & 0xFF;   // биты 13-20

    return [
        'shapeCode' => $shapeCode,
        'shape' => $shapes[$shapeCode],
        'color' => $colors[$colorCode],
        'width' => 20 + $widthCode,
        'height' => 20 + $heightCode,
    ];
}

function renderSvg(array $figure): string
{
    $width = (int)$figure['width'];
    $height = (int)$figure['height'];
    $color = htmlspecialchars((string)$figure['color'], ENT_QUOTES, 'UTF-8');
    $shapeCode = (int)$figure['shapeCode'];

    $padding = 10;
    $svgWidth = $width + $padding * 2;
    $svgHeight = $height + $padding * 2;

    $primitive = match ($shapeCode) {
        0 => sprintf(
            '<rect x="%d" y="%d" width="%d" height="%d" fill="%s" />',
            $padding, $padding, $width, $height, $color
        ),
        1 => sprintf(
            '<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s" />',
            $padding + $width / 2,
            $padding + $height / 2,
            $width / 2,
            $height / 2,
            $color
        ),
        2 => sprintf(
            '<polygon points="%s,%s %s,%s %s,%s" fill="%s" />',
            $padding + $width / 2, $padding,
            $padding + $width, $padding + $height,
            $padding, $padding + $height,
            $color
        ),
        3 => sprintf(
            '<polygon points="%s,%s %s,%s %s,%s %s,%s" fill="%s" />',
            $padding + $width / 2, $padding,
            $padding + $width, $padding + $height / 2,
            $padding + $width / 2, $padding + $height,
            $padding, $padding + $height / 2,
            $color
        ),
    };

    return sprintf(
        '<svg width="%d" height="%d" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg">%s</svg>',
        $svgWidth, $svgHeight, $svgWidth, $svgHeight, $primitive
    );
}
