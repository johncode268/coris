<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditChainState extends Model
{
    protected $table = 'audit_chain_state';

    protected $primaryKey = 'singleton_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['singleton_id', 'last_event_hash'];
}
