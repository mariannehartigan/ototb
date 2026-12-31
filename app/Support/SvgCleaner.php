<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

// An icon's SVG (the inside of its <svg>, as the icon search gives it),
// with only drawing in it: shapes, groups, and the masks and clips they
// use, with their shapes and colours. Anything else (scripts, links,
// pictures from elsewhere, styles, animation, event attributes) is dropped.
// Null if nothing is left, or it isn't SVG.
class SvgCleaner
{
    private const ELEMENTS = [
        'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon',
        'defs', 'mask', 'clipPath', 'linearGradient', 'radialGradient', 'stop',
    ];

    private const ATTRIBUTES = [
        'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points',
        'transform', 'fill', 'fill-rule', 'fill-opacity', 'clip-rule', 'stroke', 'stroke-width',
        'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
        'stroke-opacity', 'opacity', 'id', 'mask', 'clip-path', 'offset', 'stop-color', 'stop-opacity',
        'gradientUnits', 'gradientTransform', 'maskUnits', 'clipPathUnits', 'fx', 'fy', 'color',
    ];

    public static function clean(string $body, int $limit = 20000): ?string
    {
        if ($body === '' || strlen($body) > $limit) {
            return null;
        }

        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML(
            '<svg xmlns="http://www.w3.org/2000/svg">' . $body . '</svg>',
            LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded || !$document->documentElement) {
            return null;
        }

        $root = $document->documentElement;
        self::keepDrawing($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $document->saveXML($child);
        }
        $out = trim($out);

        return $out === '' ? null : $out;
    }

    private static function keepDrawing(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (!$child instanceof DOMElement) {
                // (Text and comments: none needed in drawing.)
                $node->removeChild($child);
                continue;
            }
            if (!in_array($child->localName, self::ELEMENTS, true)) {
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attribute) {
                $name = $attribute->nodeName;
                $value = $attribute->nodeValue;
                $keep = in_array($name, self::ATTRIBUTES, true)
                    // (A reference only to something in the same drawing.)
                    && (!str_contains(strtolower($value), 'url(') || preg_match('/^url\(#[\w.-]+\)$/', $value))
                    && !preg_match('/javascript:|expression\(|[<>]/i', $value);
                if (!$keep) {
                    $child->removeAttributeNode($attribute);
                }
            }
            self::keepDrawing($child);
        }
    }
}
