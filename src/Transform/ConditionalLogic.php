<?php

namespace StoutLogic\AcfBuilder\Transform;

use StoutLogic\AcfBuilder\ConditionalBuilder;

/**
 * Applies the ConditionalField Transform to the conditional_logic value
 * of each field, in the field group config.
 */
class ConditionalLogic extends IterativeTransform
{
    protected $keys = ['conditional_logic'];

    /**
     * @param \StoutLogic\AcfBuilder\FieldsBuilder $builder
     */
    public function __construct(\StoutLogic\AcfBuilder\FieldsBuilder $builder)
    {
        parent::__construct($builder);
    }

    /**
     * @return \StoutLogic\AcfBuilder\FieldsBuilder
     */
    public function getBuilder()
    {
        return parent::getBuilder();
    }

    /**
     * Walk core field arrays directly while preserving inherited traversal for custom transforms.
     */
    public function transform($config)
    {
        if (get_class($this) !== __CLASS__ || !is_array($config)) {
            return parent::transform($config);
        }

        return $this->transformConditions($config);
    }

    /**
     * Resolve conditional logic as it is encountered, without probing unrelated settings.
     * Keep the inherited traversal exclusions for field configuration that should be left intact.
     */
    private function transformConditions(array $config)
    {
        foreach ($config as $key => $value) {
            if ($key === 'conditional_logic') {
                if (is_array($value) || is_object($value)) {
                    $config[$key] = $this->transformValue($value);
                }
            } elseif (is_array($value) && !in_array($key, $this->dontRecurseKeys, true)) {
                $config[$key] = $this->transformConditions($value);
            }
        }

        return $config;
    }

    /**
     * Replace field values of a ConditionalBuilder with the proper keys using
     * the ConditionalField Transform.
     *
     * @param  array $value
     * @return array Transformed config array
     */
    public function transformValue($value)
    {
        $conditionalFieldTransform = new ConditionalField($this->getBuilder());
        return $conditionalFieldTransform->transform($value);
    }
}
