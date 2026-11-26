<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../vendor/autoload.php';
\SmartThesis\Modules\Ddss\Presentation\Http\DdssEndpoint::run('skill_gap');
