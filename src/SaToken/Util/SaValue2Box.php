<?php

namespace SaToken\Util;

/**
 * 一个装下两个值的盒子（内部工具类，如存放 token 最后活跃时间与动态 activeTimeout）
 *
 * @author click33
 * @since 1.42.0
 */
class SaValue2Box
{
    public mixed $value1 = null;
    public mixed $value2 = null;

    public function __construct(mixed $value1 = null, mixed $value2 = null)
    {
        // 单参构造：传入了形如 "123,456" 的字符串，需要拆分解析
        $argc = func_num_args();
        if ($argc === 1 && is_string($value1)) {
            $split = explode(',', $value1);
            $count = count($split);
            if ($count === 0) {
                // do nothing
            } elseif ($count === 1) {
                $this->value1 = $split[0];
            } else {
                $this->value1 = $split[0];
                $this->value2 = $split[1];
            }
            return;
        }
        $this->value1 = $value1;
        $this->value2 = $value2;
    }

    public function getValue1(): mixed
    {
        return $this->value1;
    }

    public function getValue2(): mixed
    {
        return $this->value2;
    }

    public function setValue1(mixed $value1): void
    {
        $this->value1 = $value1;
    }

    public function setValue2(mixed $value2): void
    {
        $this->value2 = $value2;
    }

    public function value1IsEmpty(): bool
    {
        return SaFoxUtil::isEmpty($this->value1);
    }

    public function value2IsEmpty(): bool
    {
        return SaFoxUtil::isEmpty($this->value2);
    }

    public function getValue1AsString(): ?string
    {
        return $this->value1 === null ? null : (string)$this->value1;
    }

    public function getValue2AsString(): ?string
    {
        return $this->value2 === null ? null : (string)$this->value2;
    }

    public function getValue1AsLong(): int
    {
        return (int)$this->value1;
    }

    public function getValue2AsLong(): int
    {
        return (int)$this->value2;
    }

    public function getValue1AsLongOrDefault(?int $defaultValue): ?int
    {
        if ($this->value1 === null) {
            return $defaultValue;
        }
        return (int)$this->value1;
    }

    public function getValue2AsLongOrDefault(?int $defaultValue): ?int
    {
        if ($this->value2 === null) {
            return $defaultValue;
        }
        return (int)$this->value2;
    }

    public function isNotValueState(): bool
    {
        return $this->value1IsEmpty() && $this->value2IsEmpty();
    }

    public function isSingleValueState(): bool
    {
        return !$this->value1IsEmpty() && $this->value2IsEmpty();
    }

    public function isDoubleValueState(): bool
    {
        return !$this->value2IsEmpty();
    }

    public function __toString(): string
    {
        if ($this->value1 === null && $this->value2 === null) {
            return '';
        }
        if ($this->value1 !== null && $this->value2 === null) {
            return (string)$this->value1;
        }
        return ($this->value1 === null ? '' : (string)$this->value1) . ','
            . ($this->value2 === null ? '' : (string)$this->value2);
    }
}
