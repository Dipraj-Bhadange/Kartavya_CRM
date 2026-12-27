<?php

namespace App\Enums;

enum DocumentType: string
{
    case Biodata = 'biodata';
    case IdentityDocument = 'identity_document';
    case EducationCertificate = 'education_certificate';
    case IncomeProof = 'income_proof';
    case Horoscope = 'horoscope';
    case Other = 'other';
}
