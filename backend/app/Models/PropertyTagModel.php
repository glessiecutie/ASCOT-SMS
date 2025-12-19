<?php
namespace App\Models;
use CodeIgniter\Model;

class PropertyTagModel extends Model
{
    protected $table = 'property_tags';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'property_number', 'item_type', 'item_id', 'request_id'
    ];
    protected $useTimestamps = true;

    /**
     * Get property tag details for a given tag/item ID (property_number or item_id)
     * Returns: requestor, end user, office, date acquired, description, related info
     */
    public function getPropertyTagDetails($tagId)
    {
        // Try to find in ICS items by property_number or id
        $row = $this->db->table('ics_items i')
            ->select('i.id as tag_id, i.property_number, i.description, i.unit_cost, i.total_cost, i.ics_id, ics.ics_date as date_acquired, ics.custodian_name as end_user, r.id as request_id, r.requestor, o.name as office, r.created_at as request_date')
            ->join('inventory_custodian_slips ics', 'i.ics_id = ics.id', 'left')
            ->join('requests r', 'ics.request_id = r.id', 'left')
            ->join('offices o', 'r.office_id = o.id', 'left')
            ->where('i.property_number', $tagId)
            ->orWhere('i.id', $tagId)
            ->get()->getRowArray();
        if ($row) {
            return [
                'tag_id' => $row['tag_id'],
                'property_number' => $row['property_number'],
                'description' => $row['description'],
                'date_acquired' => $row['date_acquired'],
                'unit_cost' => $row['unit_cost'],
                'total_cost' => $row['total_cost'],
                'requestor' => $row['requestor'],
                'end_user' => $row['end_user'],
                'office' => $row['office'],
                'request_date' => $row['request_date'],
                'related' => null // Add more info as needed
            ];
        }
        // Optionally, check PAR items if not found in ICS
        $row = $this->db->table('par_items pi')
            ->select('pi.id as tag_id, pi.property_number, pi.description, pi.unit_cost, pi.total_cost, pi.par_id, par.par_date as date_acquired, par.received_by as end_user, r.id as request_id, r.requestor, o.name as office, r.created_at as request_date')
            ->join('property_acknowledgement_receipts par', 'pi.par_id = par.id', 'left')
            ->join('requests r', 'par.request_id = r.id', 'left')
            ->join('offices o', 'r.office_id = o.id', 'left')
            ->where('pi.property_number', $tagId)
            ->orWhere('pi.id', $tagId)
            ->get()->getRowArray();
        if ($row) {
            return [
                'tag_id' => $row['tag_id'],
                'property_number' => $row['property_number'],
                'description' => $row['description'],
                'date_acquired' => $row['date_acquired'],
                'unit_cost' => $row['unit_cost'],
                'total_cost' => $row['total_cost'],
                'requestor' => $row['requestor'],
                'end_user' => $row['end_user'],
                'office' => $row['office'],
                'request_date' => $row['request_date'],
                'related' => null
            ];
        }
        return null;
    }
    
    /**
     * Get all ICS documents ready for tagging
     */
    public function getIcsIssuedDocuments()
    {
        return $this->db->table('inventory_custodian_slips ics')
            ->select('ics.id, 
                ics.ics_number as document_number, 
                ics.ics_date as date,
                u.full_name as accountable_person,
                r.id as request_id, 
                r.ris_number, 
                r.status,
                o.name as office_name,
                COUNT(ii.id) as items_count,
                SUM(CASE WHEN ii.property_number IS NOT NULL THEN 1 ELSE 0 END) as tagged_items')
            ->join('requests r', 'ics.request_id = r.id')
            ->join('offices o', 'r.office_id = o.id', 'left')
            ->join('ics_items ii', 'ics.id = ii.ics_id', 'left')
            ->join('users u', 'r.user_id = u.id', 'left')
            ->whereIn('r.status', ['Documents_Issued', 'Items_Issued', 'Sent_to_Budget', 'Received_by_Budget', 'Submitted_to_Budget'])
            ->groupBy('ics.id, ics.ics_number, ics.ics_date, u.full_name, r.id, r.ris_number, r.status, o.name')
            ->orderBy('ics.ics_date', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get all PAR documents ready for tagging
     */
    public function getParIssuedDocuments()
    {
        return $this->db->table('property_acknowledgement_receipts par')
            ->select('par.id, 
                par.par_number as document_number, 
                par.par_date as date,
                u.full_name as accountable_person,
                r.id as request_id, 
                r.ris_number, 
                r.status,
                o.name as office_name,
                COUNT(pi.id) as items_count,
                SUM(CASE WHEN pi.property_number IS NOT NULL THEN 1 ELSE 0 END) as tagged_items')
            ->join('requests r', 'par.request_id = r.id')
            ->join('offices o', 'r.office_id = o.id', 'left')
            ->join('par_items pi', 'par.id = pi.par_id', 'left')
            ->join('users u', 'r.user_id = u.id', 'left')
            ->whereIn('r.status', ['Documents_Issued', 'Items_Issued', 'Sent_to_Budget', 'Received_by_Budget', 'Submitted_to_Budget'])
            ->groupBy('par.id, par.par_number, par.par_date, u.full_name, r.id, r.ris_number, r.status, o.name')
            ->orderBy('par.par_date', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get ICS items for tagging
     */
    public function getIcsItemsForTagging($requestId)
    {
        return $this->db->table('ics_items ii')
            ->select('ii.*, ics.ics_number, ics.ics_date, u.full_name as accountable_person, 
                r.ris_number, o.name as office_name')
            ->join('inventory_custodian_slips ics', 'ii.ics_id = ics.id')
            ->join('requests r', 'ics.request_id = r.id')
            ->join('offices o', 'r.office_id = o.id', 'left')
            ->join('users u', 'r.user_id = u.id', 'left')
            ->where('ics.request_id', $requestId)
            ->get()
            ->getResultArray();
    }

    /**
     * Get PAR items for tagging
     */
    public function getParItemsForTagging($requestId)
    {
        return $this->db->table('par_items pi')
            ->select('pi.*, par.par_number, par.par_date, par.received_by, 
                r.ris_number, o.name as office_name')
            ->join('property_acknowledgement_receipts par', 'pi.par_id = par.id')
            ->join('requests r', 'par.request_id = r.id')
            ->join('offices o', 'r.office_id = o.id', 'left')
            ->where('par.request_id', $requestId)
            ->get()
            ->getResultArray();
    }

    /**
     * Generate property tags for a request (ICS and PAR items)
     */
    public function generateTagsForRequest($requestId)
    {
        $this->db->transStart();

        try {
            // Get all ICS items for this request with their quantities
            $icsItems = $this->db->table('ics_items ii')
                ->select('ii.id, ii.quantity')
                ->join('inventory_custodian_slips ics', 'ii.ics_id = ics.id')
                ->where('ics.request_id', $requestId)
                ->get()
                ->getResultArray();

            // Auto-generate property numbers for ICS items based on quantity
            $itemCounter = 1;
            foreach ($icsItems as $item) {
                $quantity = (int)$item['quantity'];
                
                // Generate property numbers for each unit of the item
                for ($i = 0; $i < $quantity; $i++) {
                    $propertyNumber = 'ICS-' . date('Y') . '-' . str_pad($requestId, 4, '0', STR_PAD_LEFT) . '-' . str_pad($itemCounter, 3, '0', STR_PAD_LEFT);
                    
                    // Store property number in the first occurrence
                    if ($i === 0) {
                        $this->db->table('ics_items')
                            ->where('id', $item['id'])
                            ->update(['property_number' => $propertyNumber]);
                    }
                    
                    // Insert into property_tags table for individual tracking
                    $this->insert([
                        'property_number' => $propertyNumber,
                        'item_type' => 'ics',
                        'item_id' => $item['id'],
                        'request_id' => $requestId
                    ]);
                    
                    $itemCounter++;
                }
            }

            // Get all PAR items for this request with their quantities
            $parItems = $this->db->table('par_items pi')
                ->select('pi.id, pi.quantity')
                ->join('property_acknowledgement_receipts par', 'pi.par_id = par.id')
                ->where('par.request_id', $requestId)
                ->get()
                ->getResultArray();

            // Auto-generate property numbers for PAR items based on quantity
            $itemCounter = 1;
            foreach ($parItems as $item) {
                $quantity = (int)$item['quantity'];
                
                // Generate property numbers for each unit of the item
                for ($i = 0; $i < $quantity; $i++) {
                    $propertyNumber = 'PAR-' . date('Y') . '-' . str_pad($requestId, 4, '0', STR_PAD_LEFT) . '-' . str_pad($itemCounter, 3, '0', STR_PAD_LEFT);
                    
                    // Store property number
                    if ($i === 0) {
                        $this->db->table('par_items')
                            ->where('id', $item['id'])
                            ->update(['property_number' => $propertyNumber]);
                    }
                    
                    // Insert into property_tags table for individual tracking
                    $this->insert([
                        'property_number' => $propertyNumber,
                        'item_type' => 'par',
                        'item_id' => $item['id'],
                        'request_id' => $requestId
                    ]);
                    
                    $itemCounter++;
                }
            }

            // Update request timestamp
            $this->db->table('requests')
                ->where('id', $requestId)
                ->update(['updated_at' => date('Y-m-d H:i:s')]);

            $this->db->transComplete();

            return $this->db->transStatus();
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to generate property tags: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all property tags for printing by request IDs
     */
    public function getTagsForPrinting($requestIds)
    {
        $allTags = [];

        foreach ($requestIds as $requestId) {
            if (empty($requestId) || $requestId === 'undefined') {
                continue;
            }

            // Get all property tags for ICS items, including quantity from request_items
            $icsTags = $this->db->table('property_tags pt')
                ->select('pt.property_number, ii.description, ics.custodian_name, ics.ics_date, o.name as office_name, ri.quantity_requested')
                ->join('ics_items ii', 'pt.item_id = ii.id')
                ->join('inventory_custodian_slips ics', 'ii.ics_id = ics.id')
                ->join('requests r', 'pt.request_id = r.id')
                ->join('offices o', 'r.office_id = o.id', 'left')
                ->join('request_items ri', 'ri.request_id = r.id AND ri.description = ii.description', 'left')
                ->where('pt.request_id', $requestId)
                ->where('pt.item_type', 'ics')
                ->get()
                ->getResultArray();

            foreach ($icsTags as $tag) {
                $allTags[] = [
                    'property_number' => $tag['property_number'],
                    'description' => $tag['description'],
                    'office' => $tag['office_name'],
                    'custodian' => $tag['custodian_name'],
                    'date' => $tag['ics_date'],
                    'type' => 'ICS',
                    'quantity' => $tag['quantity'] ?? 1
                ];
            }

            // Get all property tags for PAR items, including quantity from inspection_items
            $parTags = $this->db->table('property_tags pt')
                ->select('pt.property_number, pi.description, par.received_by, par.par_date, o.name as office_name, ii.quantity_accepted')
                ->join('par_items pi', 'pt.item_id = pi.id')
                ->join('property_acknowledgement_receipts par', 'pi.par_id = par.id')
                ->join('requests r', 'pt.request_id = r.id')
                ->join('offices o', 'r.office_id = o.id', 'left')
                ->join('inspection_items ii', 'ii.description = pi.description', 'left')
                ->where('pt.request_id', $requestId)
                ->where('pt.item_type', 'par')
                ->get()
                ->getResultArray();

            foreach ($parTags as $tag) {
                $allTags[] = [
                    'property_number' => $tag['property_number'],
                    'description' => $tag['description'],
                    'office' => $tag['office_name'],
                    'custodian' => $tag['received_by'],
                    'date' => $tag['par_date'],
                    'type' => 'PAR',
                    'quantity' => $tag['quantity'] ?? 1
                ];
            }
        }

        return $allTags;
    }
}
