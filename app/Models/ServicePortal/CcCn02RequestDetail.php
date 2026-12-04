<?php

namespace App\Models\ServicePortal;

class CcCn02RequestDetail extends ServicePortalModel
{
    protected $table = 'service_portal.cc_cn_02_request_detail';
    protected $primaryKey = 'request_id';
    public $incrementing = false;
    protected $casts = ['service_starts_on' => 'date', 'service_ends_on' => 'date'];
}
