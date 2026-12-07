<?php

namespace App\Enums;

enum OrganizationRole: string
{
    case ORGANIZATION_ADMIN = 'organization_admin';
    case MLRO = 'mlro';
    case COMPLIANCE_OFFICER = 'compliance_officer';
    case ANALYST = 'analyst';
    case AUDITOR = 'auditor';
    case READ_ONLY = 'read_only';
}