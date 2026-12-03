<?php

namespace VictorYoalli\LaravelCodeGenerator\Structure;

class Table
{
    protected $table;
    public $name;
    public $columns;

    /**
     * @param \Doctrine\DBAL\Schema\Table|string $table
     * @param array|null $columns Columns from Schema::getColumns() (Laravel 11+)
     */
    public function __construct($table, ?array $columns = null)
    {
        $this->table = $table;
        $this->name = is_string($table) ? $table : $this->table->getName();
        $this->columns = $this->getColumns($columns);
    }

    public function getColumns(?array $cols = null)
    {
        $cols = $cols ?? $this->table->getColumns();
        foreach ($cols as $col) {
            $columns[] = new Column($col);
        }
        return $columns;
    }
}
