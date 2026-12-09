<?php

namespace StoutLogic\AcfBuilder\Transform;

use StoutLogic\AcfBuilder\FieldsBuilder;
use StoutLogic\AcfBuilder\FlexibleContentBuilder;

/**
 * Namespace a field key by appending the namespace consisting of 'field'
 * and the Builder's name before the defined key.
 *
 * Ensure all lowercase.
 */
class NamespaceFieldKey extends RecursiveTransform
{
    protected $keys = ['key', 'field', 'collapsed'];

    /**
     * @param \StoutLogic\AcfBuilder\NamedBuilder $builder
     */
    public function __construct(\StoutLogic\AcfBuilder\NamedBuilder $builder)
    {
        parent::__construct($builder);
    }

    /**
     * @return \StoutLogic\AcfBuilder\NamedBuilder
     */
    public function getBuilder()
    {
        return parent::getBuilder();
    }

    public function transform($config)
    {
        if (get_class($this) !== __CLASS__ || !is_array($config)) {
            $config = parent::transform($config);
            return $this->secondTransformPass($config, $config);
        }

        $builder = $this->getBuilder();
        $builderClass = get_class($builder);
        // Core builders expose a stable name throughout a transform. Keep calling custom builders per value.
        $groupName = $builderClass === FieldsBuilder::class || $builderClass === FlexibleContentBuilder::class
            ? $builder->getName()
            : null;
        $namespace = is_string($groupName) && $groupName
            ? strtolower('field_' . str_replace(' ', '_', $groupName) . '_')
            : null;
        $hasUnresolvedField = false;
        return $this->transformNamespace($config, array_fill_keys($this->keys, true), $namespace, $hasUnresolvedField);
    }

    /**
     * Apply the namespace while walking the field tree and flag unresolved conditional references.
     * Only branches with deferred references need the second pass to search enclosing field groups.
     */
    private function transformNamespace(array $config, array $keys, &$namespace, &$parentHasUnresolvedField)
    {
        $hasUnresolvedField = array_key_exists('_field_does_not_exist', $config);

        foreach ($config as $key => $value) {
            if (isset($keys[$key]) && $this->shouldTransformValue($key, $config)) {
                // Non-string values can run user code during conversion and change the builder.
                if (!is_string($value)) {
                    $namespace = null;
                }
                $config[$key] = $namespace !== null
                    ? $namespace . strtolower(preg_replace('/^field_|^group_/', '', $value))
                    : $this->transformValue($value);
            } elseif (is_array($value)) {
                $config[$key] = $this->transformNamespace($value, $keys, $namespace, $hasUnresolvedField);
            }
        }

        if ($hasUnresolvedField) {
            $parentHasUnresolvedField = true;
            return $this->secondTransformPass($config, $config);
        }

        return $config;
    }

    /**
     * @param  string $value Key
     * @return string Namedspaced key
     */
    public function transformValue($value)
    {
        $namespace = 'field_';
        $groupName = $this->getBuilder()->getName();

        if ($groupName) {
            // remove field_ or group_ if already at the begining of the key
            $value = preg_replace('/^field_|^group_/', '', $value);
            $namespace .= str_replace(' ', '_', $groupName) . '_';
        }
        return strtolower($namespace . $value);
    }

    public function shouldTransformValue($key, $config)
    {
        if ($key === 'field' && array_key_exists('_field_does_not_exist', $config)) {
            return false;
        }

        return parent::shouldTransformValue($key, $config) && !$this->hasCustomKey($key, $config) && !$this->hasCustomCollapsedKey($key, $config);
    }

    /**
     * @param $config
     * @return bool
     */
    private function hasCustomKey($key, $config)
    {
        return ($key !== 'collapsed' && array_key_exists('_has_custom_key', $config) && $config['_has_custom_key'] === true);
    }

    /**
     * @param $config
     * @return bool
     */
    private function hasCustomCollapsedKey($key, $config)
    {
        return ($key === 'collapsed' && array_key_exists('_has_custom_collapsed_key', $config) && $config['_has_custom_collapsed_key'] === true);
    }

    private function secondTransformPass(array $config, array $parentConfig)
    {
        if (!array_key_exists('_field_does_not_exist', $config)) {
            foreach ($config as $key => $value) {
                if ($this->shouldRecurse($value, $key)) {
                    $config[$key] = $this->secondTransformPass($value, $parentConfig);
                }
            }

            return $config;
        }

        foreach ($config as $key => &$value) {
            foreach ($parentConfig as $parentField) {
                if (
                    is_array($parentField) &&
                    array_key_exists('name', $parentField) &&
                    $parentField['name'] === $config['_field_does_not_exist']
                ) {
                    $config['field'] = $parentField['key'];
                }
            }

            if ($this->shouldRecurse($value, $key)) {
                $value = $this->secondTransformPass($value, $parentConfig);
            }
        }

        return $config;
    }
}
