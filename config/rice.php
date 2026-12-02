<?php

return [

    /*
    |--------------------------------------------------------------------------
    | RSBSA numbering convention
    |--------------------------------------------------------------------------
    |
    | Registry System for Basic Sectors in Agriculture identifiers follow the
    | pattern {prefix}{sequence}, e.g. 07-0001-001051 — the format already used
    | by the records captured through the Add Farmer form.
    |
    | `prefix` keeps the DA Carmen, Bohol region/municipality code in one place
    | so the Add Farmer screen and the automatic generator can never drift
    | apart. `sequence_width` is the zero-padding width of the trailing counter.
    |
    | Sequences are never derived from the farmer count: the generator reads the
    | HIGHEST sequence already stored, so deletions and gaps can never cause a
    | collision or hand out a number twice.
    |
    */

    'rsbsa' => [
        'prefix' => env('RSBSA_PREFIX', '07-0001-'),
        'sequence_width' => 6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Farmer Complaint reference numbering
    |--------------------------------------------------------------------------
    |
    | Complaints are identified by a unique, human-readable reference such as
    | CMP-2026-000123. The sequence is derived from the highest number already
    | stored for the current year and is backed by a unique DB index, so it is
    | safe under concurrent submissions.
    |
    */

    'complaints' => [
        'prefix' => env('COMPLAINT_PREFIX', 'CMP'),
        'sequence_width' => 6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Master list / reference file import
    |--------------------------------------------------------------------------
    |
    | Configuration contracts for the spreadsheet importer. This stage ships
    | the mappings only — nothing here reads files or writes records.
    |
    | `fields` is the canonical farmer field map. The key is the importer's
    | internal field name, `target` is the farmers-table column (or the special
    | "barangay_id" resolver), and `aliases` are the header labels seen in the
    | DA reference files and in the app's own CSV template. Labels are matched
    | after ImportFieldMap::normalizeLabel() (lowercased, periods removed,
    | whitespace collapsed).
    |
    | `unsupported_headers` are columns the importer can RECOGNIZE (so the real
    | header row can still be located) but must NOT import yet, because the
    | current schema cannot represent them. They are never mapped to a field.
    |
    | `minimum_header_hits` is how many recognized labels a row must contain
    | before it is treated as the header, and `header_scan_rows` bounds the
    | search below any title/instruction rows.
    |
    */
    'import' => [

        'header_scan_rows' => 25,
        'minimum_header_hits' => 3,

        // The RSBSA gate stays UNRESOLVED until written DA confirmation and
        // approved validation rules exist. While false, every parsed row is
        // review-required: external RSBSA values are never trusted and missing
        // ones are never silently replaced with a generated number.
        'rsbsa_gate_resolved' => false,

        // Cap on per-row issues embedded in a preview payload so a large file
        // cannot bloat the staged session data.
        'preview_issue_limit' => 200,

        // Phrases that mark a trailing "sign-off" row. A row is only dropped as
        // a footer when it also has very few populated cells, so genuine farmer
        // records are never discarded by a stray word match.
        'footer_markers' => [
            'prepared by',
            'noted by',
            'approved by',
            'certified correct',
            'attested by',
            'municipal/city agriculturist',
            'signature',
        ],

        'fields' => [

            'rsbsa_number' => [
                'label' => 'RSBSA No.',
                'target' => 'rsbsa_number',
                'type' => 'string',
                'required' => false,
                // Preserving an external RSBSA is gated on written DA
                // confirmation; until then these rows are review-only and are
                // never auto-numbered by the generator.
                'gated' => true,
                'aliases' => [
                    'RSBSA No.',
                    'RSBSA No',
                    'RSBSA Number',
                    'System Generated RSBSA Number',
                    'System Generated RSBSA No.',
                ],
            ],

            'first_name' => [
                'label' => 'First Name',
                'target' => 'first_name',
                'type' => 'string',
                'required' => true,
                'aliases' => ['First Name', 'FirstName', 'Given Name'],
            ],

            'middle_name' => [
                'label' => 'Middle Name',
                'target' => 'middle_name',
                'type' => 'string',
                'required' => false,
                'aliases' => ['Middle Name', 'MiddleName', 'Middle Initial', 'Middle Initials'],
            ],

            'last_name' => [
                'label' => 'Last Name',
                'target' => 'last_name',
                'type' => 'string',
                'required' => true,
                'aliases' => ['Last Name', 'LastName', 'Surname', 'Family Name'],
            ],

            'suffix' => [
                'label' => 'Suffix',
                'target' => 'suffix',
                'type' => 'string',
                'required' => false,
                'aliases' => ['Suffix', 'Ext', 'Extension', 'Name Extension'],
            ],

            'sex' => [
                'label' => 'Sex',
                'target' => 'sex',
                'type' => 'enum',
                'required' => true,
                'enum' => ['Male', 'Female'],
                'aliases' => ['Sex', 'Gender'],
            ],

            'birthdate' => [
                'label' => 'Birthdate',
                'target' => 'birthdate',
                'type' => 'date',
                'required' => false,
                'aliases' => [
                    'Birthdate',
                    'Birth Date',
                    'Date of Birth',
                    'DOB',
                    'Birthdate (mm/dd/yy)',
                    'Birthdate (mm/dd/yyyy)',
                ],
            ],

            'contact_number' => [
                'label' => 'Contact Number',
                'target' => 'contact_number',
                'type' => 'string',
                'required' => false,
                'aliases' => [
                    'Contact Number',
                    'Contact No.',
                    'Contact',
                    'Mobile',
                    'Mobile Number',
                ],
            ],

            'barangay' => [
                'label' => 'Barangay',
                'target' => 'barangay_id',
                'type' => 'barangay',
                'required' => true,
                // The Carmen RSBSA extract carries the residence barangay in a
                // column literally labelled "FARMER ADDRESS 1" (its values are
                // barangay names, e.g. VILLARCAYO/EL SALVADOR). Values are still
                // validated against the seeded barangay list, so anything that
                // is not a known barangay is flagged rather than auto-mapped.
                'aliases' => ['Barangay', 'Brgy', 'Barangay Name', 'Farmer Address 1'],
            ],

            'farm_location' => [
                'label' => 'Farm Location',
                'target' => 'farm_location',
                'type' => 'string',
                'required' => false,
                'aliases' => ['Farm Location', 'Farm Address', 'Farm Address 1'],
            ],

            'farm_area' => [
                'label' => 'Farm Area',
                'target' => 'farm_area',
                'type' => 'decimal',
                'required' => false,
                'aliases' => [
                    'Farm Area',
                    'Farm Area (ha)',
                    'Farm Area (hectares)',
                    'Area (ha)',
                    'Hectares',
                ],
            ],

            'fca' => [
                'label' => 'Name of FCA',
                'target' => 'fca',
                'type' => 'string',
                'required' => false,
                'aliases' => [
                    'Name of FCA',
                    'FCA',
                    'FCA Name',
                    'Farmers Cooperative Association',
                ],
            ],

            // Beneficiary classifications. The canonical CSV header is the
            // short DA label ("4ps", "ip", "arb", "pwd", "sc"); the aliases
            // also accept the farmers-table column names and the descriptive
            // spellings used on real extracts. Values are Y/N (or 1/0).
            '4ps' => [
                'label' => '4Ps',
                'target' => 'is_4ps',
                'type' => 'boolean',
                'required' => false,
                'aliases' => ['4Ps', '4ps', '4P', 'is_4ps'],
            ],

            'ip' => [
                'label' => 'IP',
                'target' => 'is_ip',
                'type' => 'boolean',
                'required' => false,
                'aliases' => ['IP', 'is_ip', 'Indigenous People'],
            ],

            'arb' => [
                'label' => 'ARB',
                'target' => 'is_arb',
                'type' => 'boolean',
                'required' => false,
                'aliases' => ['ARB', 'is_arb', 'Agrarian Reform Beneficiary'],
            ],

            'pwd' => [
                'label' => 'PWD',
                'target' => 'is_pwd',
                'type' => 'boolean',
                'required' => false,
                'aliases' => ['PWD', 'is_pwd', 'Person with Disability'],
            ],

            'sc' => [
                'label' => 'SC',
                'target' => 'is_sc',
                'type' => 'boolean',
                'required' => false,
                'aliases' => ['SC', 'is_sc', 'Senior Citizen'],
            ],

        ],

        // Recognized for header detection only. The current farmer schema has
        // no column for these; importing them needs separate approval. The
        // printable masterlist's grouped name column ("Farmer's name") is
        // deliberately NOT mapped: names are never split from a single cell.
        'unsupported_headers' => [
            'No.',
            "Farmer's Name",
            'Farmer Name',
            'Name',
            'Province',
            'Municipality',
            'Quantity',
            'Date Received',
            'Signature',
            'Geotag',
            'Remarks',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Barangay alias mapping
    |--------------------------------------------------------------------------
    |
    | Reference worksheets spell some Carmen barangays differently. `aliases`
    | lists ONLY variants that map with confidence to a barangay already seeded
    | by BarangaySeeder. Keys are the normalized (lowercased, trimmed,
    | whitespace-collapsed) source value; values are the exact seeded name.
    |
    | Anything ambiguous, out-of-scope, or absent from the seeded list is listed
    | under `review` and must be resolved manually by an admin — the importer
    | never guesses.
    |
    */
    'barangays' => [

        'aliases' => [
            'guadaupe' => 'Guadalupe',
            'gudalupe' => 'Guadalupe',
            'l alibertad' => 'La Libertad',
            'lalibertad' => 'La Libertad',
            'lapaz' => 'La Paz',
            'matin ao' => 'Matin-ao',
            'montevedio' => 'Montevideo',
            'nueva vidanorte' => 'Nueva Vida Norte',
            'nueve vida norte' => 'Nueva Vida Norte',
            'pub. sur' => 'Poblacion Sur',
            'tamboan' => 'Tambo-an',
        ],

        'review' => [
            'arlene d. cabusao',
            'estaca',
            'hanlod',
            'kabulihan tubigon',
            'la union',
            'montehermoso fa',
            'municipal/city agriculturist',
            'noted by:',
            'quirino, batuan',
        ],

    ],

];
