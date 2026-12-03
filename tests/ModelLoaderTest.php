<?php

namespace VictorYoalli\LaravelCodeGenerator\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;
use VictorYoalli\LaravelCodeGenerator\LaravelCodeGeneratorServiceProvider;
use VictorYoalli\LaravelCodeGenerator\ModelLoader;
use VictorYoalli\LaravelCodeGenerator\Structure\Model;
use VictorYoalli\LaravelCodeGenerator\Tests\Fixtures\Author;
use VictorYoalli\LaravelCodeGenerator\Tests\Fixtures\Post;

class ModelLoaderTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [LaravelCodeGeneratorServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id');
            $table->string('title', 100);
            $table->text('body')->nullable();
            $table->boolean('published')->default(false);
            $table->decimal('price', 8, 2)->default(0);
            $table->date('published_on')->nullable();
            $table->timestamps();
        });
    }

    /** @test */
    #[Test]
    public function it_reads_a_model()
    {
        $model = (new ModelLoader())->load(Post::class);

        $this->assertInstanceOf(Model::class, $model);
        $this->assertSame('Post', $model->name);
        $this->assertSame(Post::class, $model->complete_name);
        $this->assertSame('posts', $model->table->name);
    }

    /** @test */
    #[Test]
    public function it_reads_the_table_columns()
    {
        $model = (new ModelLoader())->load(Post::class);

        $columns = collect($model->table->columns)->keyBy('name');

        $this->assertSame(
            ['id', 'author_id', 'title', 'body', 'published', 'price', 'published_on', 'created_at', 'updated_at'],
            $columns->keys()->all()
        );

        $this->assertSame('Integer', $columns['id']->type);
        $this->assertTrue($columns['id']->autoincrement);
        $this->assertFalse($columns['id']->nullable);

        $this->assertSame('Integer', $columns['author_id']->type);
        $this->assertFalse($columns['author_id']->autoincrement);

        $this->assertSame('String', $columns['title']->type);
        $this->assertFalse($columns['title']->nullable);

        $this->assertSame('Text', $columns['body']->type);
        $this->assertTrue($columns['body']->nullable);

        $this->assertSame('Boolean', $columns['published']->type);
        $this->assertEquals('0', $columns['published']->default);

        $this->assertSame('Decimal', $columns['price']->type);

        $this->assertSame('Date', $columns['published_on']->type);
        $this->assertSame('DateTime', $columns['created_at']->type);
        $this->assertTrue($columns['created_at']->nullable);
    }

    /** @test */
    #[Test]
    public function it_reads_the_model_relations()
    {
        $model = (new ModelLoader())->load(Post::class);

        $this->assertArrayHasKey('author', $model->relations->all());
        $relation = $model->relations['author'];
        $this->assertSame('BelongsTo', $relation->type);
        $this->assertSame('author_id', $relation->local_key);
        $this->assertSame('id', $relation->foreign_key);
        $this->assertSame('authors', $relation->model->table->name);

        $author = (new ModelLoader())->load(Author::class);
        $this->assertSame('HasMany', $author->relations['posts']->type);
    }

    /** @test */
    #[Test]
    public function it_renders_the_schema_template()
    {
        $model = (new ModelLoader())->load(Post::class);

        $json = app('code-generator')->render($model, 'schema');
        $schema = json_decode($json, true);

        $this->assertNotNull($schema, $json);
        $this->assertSame('Post', $schema['name']);
        $this->assertSame('posts', $schema['table']['name']);
        $this->assertSame('title', $schema['table']['colums'][2]['name']);
        $this->assertSame('String', $schema['table']['colums'][2]['type']);
    }

    /** @test */
    #[Test]
    public function it_renders_the_bundled_templates()
    {
        $model = (new ModelLoader())->load(Post::class);
        $options = array_fill_keys(['factory', 'controller', 'routes', 'views', 'api', 'tests', 'auth', 'request', 'lang', 'livewire'], true);
        $options += ['notification' => 'Notification', 'event' => 'Event'];

        $lang = app('code-generator')->render($model, 'blade/lang/en/Models', $options);
        $this->assertStringContainsString("'published_on' => 'Published On'", $lang);

        $factory = app('code-generator')->render($model, 'blade/database/factories/ModelFactory', $options);
        $this->assertStringContainsString("'title' => \$this->faker->text()", $factory);

        foreach (['blade/views/show', 'blade/views/create', 'livewire/views/list'] as $template) {
            $this->assertNotEmpty(app('code-generator')->render($model, $template, $options));
        }
    }

    /** @test */
    #[Test]
    public function it_registers_the_string_macros_used_by_the_templates()
    {
        $this->assertSame('published on', (string) str('PublishedOn')->human());
        $this->assertSame('user id', (string) str('user_id')->human());
        $this->assertTrue(str('password_confirmation')->matches('/password/'));
        $this->assertFalse(str('title')->matches('/password/'));
    }
}
