<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One of a person's own backgrounds (CustomBackgroundController): its word
// and its picture, an emoji or an icon's SVG (icon_body, cleaned by
// SvgCleaner, drawn icon_width by icon_height).
class CustomBackground extends Model
{
    protected $fillable = ['user_id', 'label', 'emoji', 'icon_body', 'icon_width', 'icon_height'];

    // As the page gets it (theme.js draws it).
    public function forPage(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'emoji' => $this->emoji,
            'icon' => $this->icon_body !== null
                ? ['body' => $this->icon_body, 'width' => $this->icon_width, 'height' => $this->icon_height]
                : null,
        ];
    }
}
