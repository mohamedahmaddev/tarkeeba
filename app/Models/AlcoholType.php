<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlcoholType extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_seeded' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function name(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_ar;
    }

    public function summary(): string
    {
        return app()->getLocale() === 'en' ? $this->summary_en : $this->summary_ar;
    }

    public function report(): ?string
    {
        return app()->getLocale() === 'en' ? $this->report_en : $this->report_ar;
    }
}
