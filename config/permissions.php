<?php
// Single source of truth for permissions and the default role matrix.
// The installer seeds these into the database; Super Admin can edit the matrix afterwards.
return [
  'permissions' => [
    'tickets.view'=>['View tickets','tickets'], 'tickets.view_all'=>['View all tickets (not only own)','tickets'],
    'tickets.create'=>['Submit tickets','tickets'], 'tickets.assign'=>['Assign tickets','tickets'],
    'tickets.update'=>['Update tickets','tickets'], 'tickets.close'=>['Close tickets','tickets'],
    'assets.view'=>['View assets','assets'], 'assets.create'=>['Register assets','assets'],
    'assets.edit'=>['Edit assets','assets'], 'assets.transfer'=>['Assign and transfer assets','assets'],
    'assets.dispose'=>['Dispose assets','assets'],
    'loans.request'=>['Request equipment','loans'], 'loans.view_all'=>['View all loans','loans'],
    'loans.approve'=>['Approve or reject loans','loans'], 'loans.checkout'=>['Check out equipment','loans'],
    'loans.return'=>['Record returns','loans'],
    'knowledge.view'=>['Read knowledge articles','knowledge'], 'knowledge.view_internal'=>['Read IT-staff-only articles','knowledge'],
    'knowledge.create'=>['Write articles','knowledge'], 'knowledge.publish'=>['Publish / archive articles','knowledge'],
    'monitoring.view'=>['View service status','monitoring'], 'monitoring.manage'=>['Manage monitored services','monitoring'],
    'reports.view'=>['View reports','reports'], 'audit.view'=>['View audit log','reports'],
    'users.manage'=>['Manage users and roles','admin'], 'settings.manage'=>['Manage settings','admin'],
    'backups.manage'=>['Manage backups','admin'],
  ],
  'roles' => [
    'super_admin' => ['Super Admin','Full control of the system','*'],
    'it_manager' => ['IT Manager','Runs IT operations',
      ['tickets.view','tickets.view_all','tickets.create','tickets.assign','tickets.update','tickets.close','assets.view','assets.create','assets.edit','assets.transfer','assets.dispose','loans.request','loans.view_all','loans.approve','loans.checkout','loans.return','knowledge.view','knowledge.view_internal','knowledge.create','knowledge.publish','monitoring.view','monitoring.manage','reports.view','audit.view']],
    'it_technician' => ['IT Technician','Handles support work and equipment',
      ['tickets.view','tickets.view_all','tickets.create','tickets.update','assets.view','assets.edit','assets.transfer','loans.request','loans.view_all','loans.checkout','loans.return','knowledge.view','knowledge.view_internal','knowledge.create','monitoring.view','monitoring.manage']],
    'employee' => ['Employee','Standard staff member',
      ['tickets.view','tickets.create','loans.request','knowledge.view','monitoring.view']],
    'knowledge_editor' => ['Knowledge Editor','Maintains documentation',
      ['tickets.view','tickets.create','knowledge.view','knowledge.view_internal','knowledge.create','knowledge.publish','loans.request']],
    'auditor' => ['Auditor','Read-only access to reports and audit records',
      ['tickets.view','tickets.view_all','assets.view','loans.view_all','knowledge.view','knowledge.view_internal','monitoring.view','reports.view','audit.view']],
  ],
];
