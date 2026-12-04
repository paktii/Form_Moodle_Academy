<?php

namespace App\Models\ServicePortal;

class CcCn03RequestDetail extends ServicePortalModel
{
    protected $table = 'service_portal.cc_cn_03_request_detail';
    protected $primaryKey = 'request_id';
    public $incrementing = false;
    protected $casts = ['service_starts_on' => 'date', 'service_ends_on' => 'date'];
}
