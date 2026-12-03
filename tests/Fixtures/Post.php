<?php

namespace VictorYoalli\LaravelCodeGenerator\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    public function author()
    {
        return $this->belongsTo(Author::class);
    }
}
