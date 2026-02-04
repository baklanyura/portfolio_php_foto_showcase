<?php

namespace App\Exceptions;

class ErrorCodes extends DomainException
{

    public const REQUEST_BODY_UNKNOWN = [
        'status' => 422,
        'code' => 1,
        'error' => 'Incorrect request body. Parameters: \'%s\' are unknown.'
    ];
    public const REQUEST_BODY_REQUIRED = [
        'status' => 422,
        'code' => 2,
        'error' => 'Incorrect request body. Parameters: \'%s\' are required.'
    ];

    public const REQUEST_BODY_MALFORMED = [
        'status' => 422,
        'code' => 3,
        'error' => 'Incorrect request body. Parameters: \'%s\' are malformed or incorrect.'
    ];

    public const CLIENTS_NOT_EXISTS = [
        'status' => 404,
        'code' => 4,
        'error' => 'This client was not found in database or all fields are missing in the AirTable.'
    ];
    public const CLIENTS_PASSWORD_NOT_EXISTS_DATABASE = [
        'status' => 403,
        'code' => 5,
        'error' => 'The entered password does not match with the stored in the database.'
    ];
    public const CLIENTS_PASSWORD_OLD_PASSWORD = [
        'status' => 422,
        'code' => 6,
        'error' => 'The entered password must not match the old password.'
    ];
    public const ERROR_TO_UPDATE_AIRTABLE = [
        'status' => 403,
        'code' => 7,
        'error' => 'Invalid updating AirTable.'
    ];
    public const ERROR_TO_CREATE_AIRTABLE = [
        'status' => 403,
        'code' => 8,
        'error' => 'Invalid create sending data to airtable.'
    ];
    public const ERROR_SENDING_AIRTABLE = [
        'status' => 422,
        'code' => 9,
        'error' => 'Invalid sending data to airtable.'
    ];
    public const EMAIL_NOT_EXISTS = [
        'status' => 422,
        'code' => 10,
        'error' => 'This login was not found in database.'
    ];
    public const ERROR_INVALID_SENDING = [
        'status' => 403,
        'code' => 11,
        'error' => 'Invalid sending to .'
    ];
    public const CLIENTS_NOT_EXISTS_TRANSACTION = [
        'status' => 403,
        'code' => 12,
        'error' => 'Client has no transaction'
    ];
    public const ERROR_CREDENTIALS = [
        'status' => 422,
        'code' => 13,
        'error' => 'Invalid credentials'
    ];
    public const SOMETHING_WRONG = [
        'status' => 403,
        'code' => 14,
        'error' => 'Something wrong'
    ];
    public const CLIENT_NOT_MONEY = [
        'status' => 422,
        'code' => 15,
        'error' => 'Client have not money'
    ];
    public const EMAIL_NOT_EXISTS_AIRTABLE = [
        'status' => 403,
        'code' => 16,
        'error' => 'This login was not found in AirTable.'
    ];
    public const CLIENTS_PASSWORD_NOT_EXISTS_AIRTABLE = [
        'status' => 422,
        'code' => 17,
        'error' => ' Wrong password entered or not found in AirTable.'
    ];
    public const CLIENTS_PASSWORD_NOT_CORRECT = [
        'status' => 422,
        'code' => 18,
        'error' => 'The password you entered is not correct or is not found in the AirTable.'
    ];
    public const ERROR_TO_UPDATE_LOCAL_TABLE = [
        'status' => 403,
        'code' => 19,
        'error' => 'Invalid updating local table.'
    ];
    public const ERROR_TO_CREATE_LOCAL_TABLE = [
        'status' => 403,
        'code' => 20,
        'error' => 'Invalid create sending data to local table.'
    ];
    public const ERROR_SENDING_LOCAL_TABLE = [
        'status' => 422,
        'code' => 21,
        'error' => 'Invalid sending data to local table.'
    ];

    public const ERROR_WAS_USED_TEST_ORDER = [
        'status' => 403,
        'code' => 21,
        'error' => 'This user have already used free order.'
    ];

    public const ERROR_COUNTRY_LIST = [
        'status' => 403,
        'code' => 20,
        'error' => 'Country not found.'
    ];
    public const ERROR_LOCALE_FOUND = [
        'status' => 403,
        'code' => 20,
        'error' => 'Location undefined.'
    ];

}
