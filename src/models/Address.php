<?php
namespace verbb\formie\models;

use craft\base\Model;
use craft\helpers\ArrayHelper;
use craft\helpers\StringHelper;

class Address extends Model
{
    // Properties
    // =========================================================================

    public $autocomplete;
    public $address1;
    public $address2;
    public $address3;
    public $city;
    public $state;
    public $zip;
    public $country;


    // Public Methods
    // =========================================================================

    /**
     * Only declared attributes are accepted. Field values arrive straight from requests, and Yii would
     * otherwise treat config keys such as `on …` and `as …` as event handlers and behaviours to attach.
     */
    public function __construct($config = [])
    {
        $config = is_array($config) ? array_intersect_key($config, array_flip($this->attributes())) : [];

        parent::__construct($config);
    }

    /**
     * @return string
     */
    public function __toString()
    {
        if ($this->autocomplete) {
            return $this->autocomplete;
        }

        $address = ArrayHelper::filterEmptyStringsFromArray([
            StringHelper::trim($this->address1 ?? ''),
            StringHelper::trim($this->address2 ?? ''),
            StringHelper::trim($this->address3 ?? ''),
            StringHelper::trim($this->city ?? ''),
            StringHelper::trim($this->state ?? ''),
            StringHelper::trim($this->zip ?? ''),
            StringHelper::trim($this->country ?? ''),
        ]);

        return implode(', ', $address);
    }

}
