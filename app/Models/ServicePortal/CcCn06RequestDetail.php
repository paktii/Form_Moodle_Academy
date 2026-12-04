<?php

namespace App\Models\ServicePortal;

class CcCn06RequestDetail extends ServicePortalModel
{
    protected $table = 'service_portal.cc_cn_06_request_detail';
    protected $primaryKey = 'request_id';
    public $incrementing = false;
    protected $casts = [
        'bypass_ipass_required' => 'boolean',
        'public_ip_required' => 'boolean',
    ];
}
