<?php

namespace VictorYoalli\LaravelCodeGenerator\Structure;

use Doctrine\DBAL\Types\Type;
use Illuminate\Support\Str;

class Column
{
    protected $_column;
    public $name ;
    public $type ;
    public $length ;
    public $nullable ;
    public $autoincrement ;
    public $default ;

    /**
     * Native column type names (as returned by Schema::getColumns(), used on
     * Laravel 11+) mapped to the Doctrine DBAL type names this package has
     * always exposed in $column->type.
     */
    protected const NATIVE_TYPES = [
        'char' => 'String',
        'bpchar' => 'String',
        'nchar' => 'String',
        'varchar' => 'String',
        'nvarchar' => 'String',
        'character' => 'String',
        'character varying' => 'String',
        'enum' => 'String',
        'set' => 'String',
        'inet' => 'String',
        'cidr' => 'String',
        'macaddr' => 'String',
        'interval' => 'String',
        'tinytext' => 'Text',
        'text' => 'Text',
        'mediumtext' => 'Text',
        'longtext' => 'Text',
        'ntext' => 'Text',
        'clob' => 'Text',
        'bigint' => 'BigInt',
        'int8' => 'BigInt',
        'bigserial' => 'BigInt',
        'integer' => 'Integer',
        'int' => 'Integer',
        'int4' => 'Integer',
        'mediumint' => 'Integer',
        'serial' => 'Integer',
        'smallint' => 'SmallInt',
        'int2' => 'SmallInt',
        'smallserial' => 'SmallInt',
        'tinyint' => 'Boolean',
        'bool' => 'Boolean',
        'boolean' => 'Boolean',
        'bit' => 'Boolean',
        'decimal' => 'Decimal',
        'numeric' => 'Decimal',
        'money' => 'Decimal',
        'float' => 'Float',
        'float4' => 'Float',
        'float8' => 'Float',
        'double' => 'Float',
        'double precision' => 'Float',
        'real' => 'Float',
        'date' => 'Date',
        'year' => 'Date',
        'datetime' => 'DateTime',
        'datetime2' => 'DateTime',
        'smalldatetime' => 'DateTime',
        'timestamp' => 'DateTime',
        'timestamp without time zone' => 'DateTime',
        'timestamptz' => 'DateTimeTz',
        'timestamp with time zone' => 'DateTimeTz',
        'datetimeoffset' => 'DateTimeTz',
        'time' => 'Time',
        'timetz' => 'Time',
        'time without time zone' => 'Time',
        'time with time zone' => 'Time',
        'json' => 'Json',
        'jsonb' => 'Json',
        'uuid' => 'Guid',
        'uniqueidentifier' => 'Guid',
        'binary' => 'Binary',
        'varbinary' => 'Binary',
        'bytea' => 'Blob',
        'tinyblob' => 'Blob',
        'blob' => 'Blob',
        'mediumblob' => 'Blob',
        'longblob' => 'Blob',
    ];

    public function __construct($column)
    {
        $this->_column = $column;

        if (is_array($column)) {
            $this->fromNative($column);
            return;
        }

        $this->name = $this->_column->getName();
        $this->type = $this->getTypeString($this->_column->getType());
        $this->length = $this->_column->getLength();
        $this->nullable = !$this->_column->getNotNull();
        $this->autoincrement = $this->_column->getAutoincrement();
        $this->default = $this->_column->getDefault();
    }

    /**
     * Build the column from the array returned by Schema::getColumns()
     * (used on Laravel 11+, which dropped its Doctrine DBAL integration).
     */
    protected function fromNative(array $column)
    {
        $typeName = strtolower($column['type_name']);

        $this->name = $column['name'];
        $this->type = static::NATIVE_TYPES[$typeName] ?? Str::studly($typeName);
        $this->length = $this->getNativeLength($column['type'] ?? '');
        $this->nullable = (bool) $column['nullable'];
        $this->autoincrement = (bool) $column['auto_increment'];
        $this->default = $this->getNativeDefault($column['default']);
    }

    private function getNativeLength(string $type)
    {
        if (!in_array($this->type, ['String', 'Binary']) || !preg_match('/\((\d+)\)/', $type, $matches)) {
            return null;
        }

        return (int) $matches[1];
    }

    private function getNativeDefault($default)
    {
        // MariaDB reports a missing default as NULL, PostgreSQL uses nextval() for serial columns.
        if ($this->autoincrement || $default === null || strtoupper($default) === 'NULL') {
            return null;
        }

        if (preg_match("/^'(.*)'(::[\w\s]+)?$/s", $default, $matches)) {
            return str_replace("''", "'", $matches[1]);
        }

        if ($this->type === 'Boolean' && in_array(strtolower($default), ['true', 'false'])) {
            return strtolower($default) === 'true';
        }

        return $default;
    }

    private function getTypeString(string|Type $type)
    {
        return is_object($type)?preg_replace(
            "/Doctrine\\\\DBAL\\\\Types\\\\([a-zA-B]+)Type/i",
            '$1',
            get_class($type)
        ):str_replace("\\", "", $type);
    }
}
