<?php

namespace Tests\Support\Libraries;

use Config\App;

/**
 * Reads values from the App config without applying external overrides.
 */
class ConfigReader extends App
{
    public function __construct()
    {
    }
}
