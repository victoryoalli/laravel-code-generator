<?php

namespace VictorYoalli\LaravelCodeGenerator\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class Author extends Model
{
    public function posts()
    {
        return $this->hasMany(Post::class);
    }
}
