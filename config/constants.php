<?php
// Fixed application constants. Nothing secret lives here.
const ITOMS_VERSION = '1.0.0';
const ITOMS_NAME = 'IT Operations Management System';

const TICKET_STATUSES = ['open'=>'Open','assigned'=>'Assigned','in_progress'=>'In Progress','pending'=>'Pending','resolved'=>'Resolved','closed'=>'Closed'];
const TICKET_PRIORITIES = ['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'];
const ASSET_STATUSES = ['available'=>'Available','assigned'=>'Assigned','on_loan'=>'On Loan','under_maintenance'=>'Under Maintenance','damaged'=>'Damaged','retired'=>'Retired','disposed'=>'Disposed'];
const ASSET_CONDITIONS = ['new'=>'New','good'=>'Good','fair'=>'Fair','poor'=>'Poor','broken'=>'Broken'];
const LOAN_STATUSES = ['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','checked_out'=>'Checked out','returned'=>'Returned','overdue'=>'Overdue','cancelled'=>'Cancelled'];
const SERVICE_STATES = ['operational'=>'Operational','degraded'=>'Degraded','down'=>'Down','unknown'=>'Unknown'];
const SERVICE_KINDS = ['website'=>'Website','cloud'=>'Cloud service','api'=>'API','other'=>'Other'];
const KB_STATUSES = ['draft'=>'Draft','in_review'=>'In review','published'=>'Published','archived'=>'Archived'];

const UPLOAD_MAX_BYTES = 4194304; // 4 MB, safe for InfinityFree
const UPLOAD_ALLOWED = ['png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','gif'=>'image/gif','pdf'=>'application/pdf','txt'=>'text/plain','log'=>'text/plain'];
