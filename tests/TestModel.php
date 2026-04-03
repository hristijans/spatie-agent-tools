<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests;

use Illuminate\Database\Eloquent\Model;
use Spatie\Tags\HasTags;

class TestModel extends Model
{
    use HasTags;

    protected $table = 'test_models';

    protected $guarded = [];
}
