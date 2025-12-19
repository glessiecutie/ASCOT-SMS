<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

// ====================================================================
// ASCOT SPMS API - VERSION 1 (GROUPED)
// Base URL: /ascotinventory/api/v1/
// ====================================================================

$routes->group('ascotinventory/api/v1', function ($routes) {

    // --- 1. CORE WORKFLOW: RIS & PR ---
    // Base URL: /ascotinventory/api/v1/requests/
    $routes->group('requests', function ($routes) {
        $routes->post('ris/validate', 'Ris::validateRisStatus');
        // Step 1: RIS Submission
        $routes->post('ris/submit', 'Ris::submit');
        $routes->post('ris/upload-requirement', 'Ris::uploadRequirement');
        $routes->get('ris/list', 'Ris::listByUser');
        $routes->get('all/(:num)', 'Ris::getAllRequests/$1');
        $routes->get('ris/readyfordraft', 'Ris::getReadyForDrafting');
        $routes->get('ris/readyforissuance', 'Ris::getReadyForIssuance');
        $routes->post('ris/move-to-inspection', 'Ris::moveToInspection');
        $routes->get('ris/files/(:num)', 'Api\RisFilesController::show/$1');
        $routes->get('ris/files/download/(:any)', 'Api\RisFilesController::download/$1');
        $routes->get('ris/requirements/(:num)', 'Ris::getRequirements/$1');
        $routes->get('ris/view/(:num)', 'Ris::viewRis/$1');
        $routes->get('ris/download-requirement/(:num)', 'Ris::downloadRequirement/$1');

        // Step 2: PR Generation & Approval Check
        $routes->get('pr/list', 'PrController::list');                        // List all PRs
        $routes->get('pr/generate/(:num)', 'PrController::generateDraft/$1'); // Get RIS data to draft PR
        $routes->post('pr/create', 'PrController::create');                   // Finalize PR document
        $routes->get('pr/details/(:num)', 'PrController::details/$1'); // Get full PR details for approval

        // Actual Unit Cost Update
        $routes->post('items/update-actual-cost', 'Ris::updateActualUnitCost');
    });









    // --- PROPERTY TRANSFER REQUESTS (PTR) ---
    $routes->group('property-transfer', function ($routes) {
        $routes->get('requests', 'PropertyTransferController::listRequests'); // GET /property-transfer/requests?status=Pending_SPMU
        $routes->post('approve-spmu/(:num)', 'PropertyTransferController::approveBySpmu/$1');
        $routes->post('approve-enduser/(:num)', 'PropertyTransferController::approveByEndUser/$1');
    });
    // --- USER LISTING (for PTR End User select) ---
    $routes->get('users', 'UserController::index');
    // Property Tag QR lookup API
    $routes->get('property-tag/(:any)', 'PropertyTagController::getPropertyTag/$1');
    // --- RIS REQUIREMENTS FILE VIEW ---
    $routes->get('ris-requirements/view/(:num)', 'RisRequirementController::view/$1');
    // --- END USER: Accounted/Released Items ---
    // Base URL: /ascotinventory/api/v1/enduser/
    $routes->group('enduser', function ($routes) {
        $routes->get('accounted-items', 'EndUserController::accountedItems');
        $routes->post('request-ptr', 'EndUserController::requestPtr');
    });
    
    // --- DATABASE BACKUP & RESTORE ---
    $routes->get('database/backup', 'BackupController::backupDatabase');
    $routes->post('database/restore', 'BackupController::restoreDatabase');

    // --- UNIFIED FORM PDF GENERATION ---
    // Supports: RIS, PR, IAR, ICS, RSMI, PAR, PTR, PRS, RSEPI, RPCPPE, RPCI
    $routes->group('forms/pdf', function ($routes) {
        $routes->get('generate/(:alpha)/(:num)', 'FormPdfController::generate/$1/$2');
        $routes->get('preview/(:alpha)/(:num)', 'FormPdfController::preview/$1/$2');
        $routes->get('download/(:alpha)/(:num)', 'FormPdfController::download/$1/$2');
    });

    // --- OFFICES MANAGEMENT ---
    $routes->group('offices', function ($routes) {
        $routes->get('', 'OfficeController::list');
        $routes->post('create', 'OfficeController::create');
        $routes->post('update/(:num)', 'OfficeController::update/$1');
        $routes->post('delete/(:num)', 'OfficeController::delete/$1');
    });

    // --- FUND CLUSTERS MANAGEMENT ---
    $routes->group('fund-clusters', function ($routes) {
        $routes->get('', 'FundClusterController::list');
        $routes->post('create', 'FundClusterController::create');
        $routes->post('update/(:num)', 'FundClusterController::update/$1');
        $routes->post('delete/(:num)', 'FundClusterController::delete/$1');
    });

    // --- 1. AUTHENTICATION GROUP (No permission check needed here) ---
    // Base URL: /ascotinventory/api/v1/auth/
    $routes->group('auth', function ($routes) {
        // Login & Registration
        $routes->post('login', 'Auth::login');
        $routes->post('register', 'Auth::register'); // Public registration for EndUser
        
        // OTP Verification (First Login)
        $routes->post('verify-otp', 'Auth::verifyOTP');
        $routes->post('resend-otp', 'Auth::resendOTP');
        $routes->get('check-first-login/(:num)', 'Auth::checkFirstLogin/$1');
        
        // Password Reset Flow
        $routes->post('forgot-password', 'Auth::forgotPassword');
        $routes->post('verify-reset-token', 'Auth::verifyResetToken');
        $routes->post('reset-password', 'Auth::resetPassword');
    });


    // --- 2. USER MANAGEMENT GROUP ---
    // Base URL: /ascotinventory/api/v1/users/
    // (These routes should ideally be protected by a SuperAdmin/Admin filter)
    $routes->group('users', function ($routes) {
        $routes->post('create', 'Users::create');
        $routes->post('update', 'Users::updateUser'); // Example update route (non-ID)
        $routes->post('update/(:num)', 'Users::updateUserById/$1');
        $routes->post('update/status', 'Users::updateUserStatus');
        $routes->post('change-password', 'Users::ChangePassword');
        $routes->post('reset-password', 'Users::resetPassword');
        $routes->get('getUsersList', 'Users::getAllUserList');
        $routes->get('user/(:num)', 'Users::getUserById/$1');
        $routes->post('getUserDetails', 'Users::getUserDetails'); // Assumed to use POST for body data
        $routes->get('search', 'Users::search');

        // Role-based permission validation
        $routes->post('validatePermission', 'Users::validatePermission');
        $routes->post('getAccessibleMenus', 'Users::getAccessibleMenusAPI');

        // Profile management
        $routes->post('update-profile', 'Users::updateProfile');
        $routes->post('change-password-profile', 'Users::changePasswordProfile');
    });


    // --- SPMU VALIDATION WORKFLOW ---
    // Base URL: /ascotinventory/api/v1/ris/
    $routes->group('ris', function ($routes) {
        $routes->get('list', 'Ris::list');                                // List all RIS with filters
        $routes->post('validate/(:num)', 'Ris::validateRequest/$1');      // Validate & approve RIS
        $routes->post('decline/(:num)', 'Ris::decline/$1');               // Decline RIS request
    });

    // --- VPAA PR APPROVAL WORKFLOW ---
    // Base URL: /ascotinventory/api/v1/pr/
    $routes->group('pr', function ($routes) {
        $routes->post('approve/(:num)', 'PrController::approve/$1'); // Approve PR
        $routes->post('decline/(:num)', 'PrController::decline/$1'); // Decline PR
    });

    // --- PROCUREMENT CANVASSING & VERIFICATION ---
    // Base URL: /ascotinventory/api/v1/procurement/
    $routes->group('procurement', function ($routes) {
        $routes->get('list', 'ProcurementController::listPRs');            // List PRs for procurement
        $routes->post('canvass/(:num)', 'ProcurementController::canvassPrices/$1'); // Save canvassed prices
        $routes->post('verify/(:num)', 'ProcurementController::verifyAndProceed/$1'); // Verify and proceed/notify
    });

    // --- ADMIN AIDE DOCUMENT PREPARATION (RSMI & RPCI) ---
    // Base URL: /ascotinventory/api/v1/documents/
    $routes->group('documents', function ($routes) {
        $routes->get('ready-for-preparation', 'DocumentPreparationController::getReadyRequests'); // List requests ready for doc prep
        $routes->post('prepare', 'DocumentPreparationController::prepareDocuments'); // Prepare RSMI & RPCI
        $routes->post('move-to-inspection/(:num)', 'DocumentPreparationController::moveToInspection/$1'); // Move to inspection
    });

    // --- INSPECTOR RECEIVING & INSPECTION ---
    // Base URL: /ascotinventory/api/v1/inspector/
    $routes->group('inspector', function ($routes) {
        $routes->get('delivered-items', 'InspectorController::getDeliveredItems'); // List items for inspection
        $routes->post('complete-inspection', 'InspectorController::completeInspection'); // Complete inspection
        $routes->post('forward-to-spmu/(:num)', 'InspectorController::forwardToSPMU/$1'); // Forward to SPMU Head
    });

    // --- SPMU HEAD: Item Processing & Document Issuance ---
    // Base URL: /ascotinventory/api/v1/spmu/
    $routes->group('spmu', function ($routes) {
        $routes->get('inspected-items', 'SpmuController::getInspectedItems'); // List items forwarded by inspector
        $routes->get('inspection-details/(:num)', 'SpmuController::getInspectionDetails/$1'); // Get inspection details
        $routes->post('process-and-issue', 'SpmuController::processAndIssueDocuments'); // Process items & issue SCAR/ICS/PAR

        // SPMU Head Dashboard: Item breakdown (ICS/PAR)
        $routes->get('item-breakdown', 'SpmuController::itemBreakdown');
        
        // Final Review & Issuance
        $routes->get('ready-for-issuance', 'SpmuController::getReadyForIssuance'); // Get requests ready for final issuance
        $routes->get('request-full-details/(:num)', 'SpmuController::getRequestFullDetails/$1'); // Get complete request with all docs
        $routes->post('issue-to-end-user', 'SpmuController::issueToEndUser'); // Issue items to end user
        $routes->post('send-to-budget', 'SpmuController::sendToBudget'); // Send documents to Budget Office

        // Dashboard counts for SPMU Head
        $routes->get('dashboard-counts', 'SpmuController::dashboardCounts');
    });

    // --- ADMIN OFFICER: Property Tag Generation & Printing ---
    // Base URL: /ascotinventory/api/v1/property-tags/
    $routes->group('property-tags', function ($routes) {
        $routes->get('issued-documents', 'PropertyTagController::getIssuedDocuments'); // Get ICS/PAR documents
        $routes->get('ics-items/(:num)', 'PropertyTagController::getIcsItems/$1'); // Get ICS items
        $routes->get('par-items/(:num)', 'PropertyTagController::getParItems/$1'); // Get PAR items
        $routes->post('generate', 'PropertyTagController::generatePropertyTags'); // Generate property tags
        $routes->get('print/(:any)', 'PropertyTagController::printPropertyTags/$1'); // Print tags PDF
    });

    // --- ADMIN OFFICER: Unserviceable Property & Waste Materials ---
    // Base URL: /ascotinventory/api/v1/unserviceable-property/
    $routes->group('unserviceable-property', function ($routes) {
        $routes->get('items', 'UnserviceablePropertyController::getUnserviceableItems'); // Get unserviceable items
        $routes->post('iirup/generate', 'UnserviceablePropertyController::generateIIRUP'); // Generate IIRUP
        $routes->post('wmr/generate', 'UnserviceablePropertyController::generateWMR'); // Generate WMR
        $routes->get('iirup/pdf/(:num)', 'UnserviceablePropertyController::viewIIRUPPDF/$1'); // View IIRUP PDF
        $routes->get('wmr/pdf/(:num)', 'UnserviceablePropertyController::viewWMRPDF/$1'); // View WMR PDF
    });


    // --- 4. RECEIVING & INSPECTION (IAR) ---
    // Base URL: /ascotinventory/api/v1/receiving/
    $routes->group('receiving', function ($routes) {
        // NEW: IAR Workflow Integration
        $routes->get('iar/awaiting-delivery', 'IarController::getAwaitingDelivery'); // Get requests awaiting delivery
        $routes->post('iar/create', 'IarController::createIAR');                     // Create IAR record
        
        // Step 4: IAR Inspection and Acceptance
        $routes->get('iar/form/(:num)', 'IarController::getIarForm/$1');  // Get IAR details and items for PR
        $routes->post('iar/submit', 'IarController::submitIar');          // Finalize IAR, update inventory
        $routes->get('iar/readyforiar', 'IarController::getReadyForIar');
        $routes->get('iar/list', 'IarController::getIarList');
        $routes->get('iar/items/(:num)', 'IarController::getIarItems/$1');
        $routes->post('iar/saveInspectionDetails', 'IarController::saveInspectionDetails');
        $routes->post('iar/previewIarPdf', 'IarController::previewIarPdf');
        $routes->get('iar/scar/preview/(:num)', 'IarController::previewScarPdf/$1');
        $routes->post('iar/proceed-next-step/(:num)', 'IarController::proceedToNextStep/$1');
        $routes->post('iar/scar/mark-issued/(:num)', 'IarController::markScarIssued/$1');
    });


    // --- 5. INVENTORY & ISSUANCE (RSMI, ICS/PAR) ---
    // Base URL: /ascotinventory/api/v1/inventory/
    $routes->group('inventory', function ($routes) {
        // Step 6: Expendable Supplies (RSMI)
        $routes->get('rsmi/generate/(:num)', 'RsmiController::generateRsmiForm/$1');
        $routes->post('rsmi/issue', 'RsmiController::issueRsmi');
        $routes->get('rsmi/getpdf/(:any)', 'RsmiController::getRsmiPdf/$1');
        $routes->post('rsmi/generate-pdf/(:any)', 'RsmiController::generateRsmiPdf/$1');
        $routes->get('rsmi/by-ris/(:num)', 'RsmiController::getRsmiByRis/$1');

        // Property Tag Requests
        $routes->get('property/requests', 'PropertyTagController::requests');
        $routes->get('property/tags/(:num)', 'PropertyTagController::tags/$1');
        $routes->get('property/tags/pdf/(:num)', 'PropertyTagController::tagsPdf/$1');
    });

    // --- PROPERTY TRANSFERS & RETURNS (PTR/PRS) - OPTIONAL FUTURE FEATURE ---
    // Commented out - not part of current workflow
    // Uncomment if implementing property transfer/return functionality
    /*
    $routes->group('property-transfers', function ($routes) {
        $routes->get('', 'PropertyTransferController::index');
        $routes->get('(:num)', 'PropertyTransferController::show/$1');
        $routes->post('', 'PropertyTransferController::create');
        $routes->post('preview', 'PropertyTransferController::preview');
        $routes->put('(:num)', 'PropertyTransferController::update/$1');
        $routes->delete('(:num)', 'PropertyTransferController::delete/$1');
    });

    $routes->group('property-return-slips', function ($routes) {
        $routes->get('', 'PropertyReturnController::index');
        $routes->get('(:num)', 'PropertyReturnController::show/$1');
        $routes->post('', 'PropertyReturnController::create');
        $routes->post('preview', 'PropertyReturnController::preview');
        $routes->put('(:num)', 'PropertyReturnController::update/$1');
        $routes->delete('(:num)', 'PropertyReturnController::delete/$1');
    });
    */


    // --- 6. BUDGET, REPORTING & DISPOSAL (Step 7) ---
    // Base URL: /ascotinventory/api/v1/reports/
    $routes->group('reports', function ($routes) {
        // Step 7: Final Submission
        $routes->post('budget/submit/(:num)', 'BudgetController::submitToBudget/$1');

        // Inventory Reports
        $routes->get('audit/rpcppe', 'ReportingController::generateRpcppe');

        // Disposal
        $routes->post('disposal/condemn', 'DisposalController::condemnProperty');
    });

    // --- BUDGET OFFICE: Receipt Management ---
    // Base URL: /ascotinventory/api/v1/budget/
    $routes->group('budget', function ($routes) {
        $routes->get('receipts', 'BudgetController::getReceipts'); // Get receipts sent to Budget Office
        $routes->get('receipt-details/(:num)', 'BudgetController::getReceiptDetails/$1'); // Get full receipt details
        $routes->post('acknowledge-receipt', 'BudgetController::acknowledgeReceipt'); // Acknowledge receipt
        $routes->post('archive-receipt', 'BudgetController::archiveReceipt'); // Archive receipt
    });


    // --- 9. DASHBOARD STATS ---
    $routes->group('dashboard', function ($routes) {
        $routes->get('stats', 'DashboardController::stats');
        $routes->get('pending-approvals', 'DashboardController::pendingApprovals');
        $routes->get('ready-to-issue', 'DashboardController::readyToIssue');
        $routes->get('budget-approval', 'DashboardController::budgetApproval');
        $routes->get('disposal-reports', 'DashboardController::disposalReports');
        $routes->get('my-requests', 'DashboardController::myRequests');
        $routes->get('declined-requests', 'DashboardController::declinedRequests');
        $routes->get('completed-requests', 'DashboardController::completedRequests');
    });
    // --- 8. BUDGET ALLOCATIONS ---
    $routes->group('budget', function ($routes) {
        $routes->get('list', 'BudgetController::list');
        $routes->post('create', 'BudgetController::create');
        $routes->get('pending', 'BudgetController::pending');
        $routes->post('approve/(:num)', 'BudgetController::approve/$1');
        $routes->post('decline/(:num)', 'BudgetController::decline/$1');
    });


    // --- Others ---
    // Base URL: /ascotinventory/api/v1/masterdata/
    $routes->group('masterdata', function ($routes) {
        // Inventory Reports
        $routes->get('offices/list', 'MasterDataController::listOffices');
        $routes->get('funds/list', 'MasterDataController::listFunds');
    });

    $routes->get('requests/ris/items/(:num)', 'Ris::getRisItems/$1');
    // Removed duplicate - now inside requests group

    // --- RPCI REPORTS ---
    $routes->group('rpcis', function ($routes) {
        $routes->post('create', 'Api\RpcisController::create');
        $routes->get('show/(:num)', 'Api\RpcisController::show/$1');
        $routes->get('list', 'Api\RpcisController::list');
        $routes->get('pdf/view/(:any)', 'Api\RpcisController::viewPdf/$1');
    });

    // --- PROPERTY TRANSFER APPROVALS ---
    $routes->group('property-transfers', function ($routes) {
        $routes->post('approve-spmu/(:num)', 'PropertyTransferController::approveBySpmu/$1');
        $routes->post('approve-enduser/(:num)', 'PropertyTransferController::approveByEndUser/$1');
    });

});
