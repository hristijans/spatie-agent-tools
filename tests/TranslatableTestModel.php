<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class TranslatableTestModel extends Model
{
    use HasTranslations;

    protected $table = 'translatable_test_models';

    protected $guarded = [];

    /** @var array<int, string> */
    public array $translatable = ['name', 'description'];
}
