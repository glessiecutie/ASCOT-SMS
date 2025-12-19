<template>
  <q-page padding>
    <div class="row q-col-gutter-md">
      <div class="col-12">
        <q-card flat bordered>
          <q-card-section>
            <div class="text-h5">Inventory System Workflow</div>
            <div class="text-caption text-grey-7">Visual representation of the inventory management process</div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Flowchart -->
      <div class="col-12">
        <q-card flat bordered>
          <q-card-section>
            <div class="flowchart-container">
              <!-- Step 1 -->
              <div class="flow-step start-step">
                <q-icon name="play_circle" size="32px" />
                <div class="step-title">Start</div>
              </div>

              <div class="flow-arrow">⬇</div>

              <!-- Step 2 -->
              <div class="flow-step" @click="navigateTo('RisSubmit')">
                <q-icon name="description" size="32px" color="primary" />
                <div class="step-title">Prepare RIS + Project Proposal</div>
                <div class="step-subtitle">(APP-CSF / PPMP)</div>
                <q-badge color="primary" class="q-mt-sm">Click to navigate</q-badge>
              </div>

              <div class="flow-arrow">⬇</div>

              <!-- Step 3 -->
              <div class="flow-step" @click="navigateTo('SpmuRequestReceive')">
                <q-icon name="send" size="32px" color="primary" />
                <div class="step-title">Send Requirements to SPMU Head</div>
                <q-badge color="primary" class="q-mt-sm">Click to navigate</q-badge>
              </div>

              <div class="flow-arrow">⬇</div>

              <!-- Step 4 -->
              <div class="flow-step" @click="navigateTo('PropertyActionDecision')">
                <q-icon name="inventory" size="32px" color="green" />
                <div class="step-title">Receive Items</div>
                <div class="step-subtitle">Sign RSMI / ICS / PAR</div>
                <q-badge color="primary" class="q-mt-sm">Click to navigate</q-badge>
              </div>

              <div class="flow-arrow">⬇</div>

              <!-- Decision Point -->
              <div class="flow-decision">
                <q-icon name="help" size="48px" color="orange" />
                <div class="step-title">Next Action?</div>
              </div>

              <!-- Decision Branches -->
              <div class="decision-branches">
                <!-- Transfer Branch -->
                <div class="branch">
                  <div class="branch-label">Transfer</div>
                  <div class="flow-arrow-small">⬇</div>
                  <div class="flow-step small-step" @click="navigateTo('PropertyTransfer')">
                    <q-icon name="swap_horiz" size="24px" color="blue" />
                    <div class="step-title">Prepare PTR</div>
                    <q-badge color="blue" class="q-mt-xs" style="font-size: 9px;">Click to navigate</q-badge>
                  </div>
                </div>

                <!-- Return Branch -->
                <div class="branch">
                  <div class="branch-label">Return</div>
                  <div class="flow-arrow-small">⬇</div>
                  <div class="flow-step small-step" @click="navigateTo('PropertyReturn')">
                    <q-icon name="keyboard_return" size="24px" color="orange" />
                    <div class="step-title">Prepare PRS</div>
                    <q-badge color="orange" class="q-mt-xs" style="font-size: 9px;">Click to navigate</q-badge>
                  </div>
                </div>

                <!-- None Branch -->
                <div class="branch">
                  <div class="branch-label">None</div>
                  <div class="flow-arrow-small">⬇</div>
                  <div class="flow-step small-step">
                    <q-icon name="check_circle" size="24px" color="green" />
                    <div class="step-title">Complete</div>
                  </div>
                </div>
              </div>

              <!-- Converge -->
              <div class="flow-arrow q-mt-lg">⬇</div>

              <!-- End Step -->
              <div class="flow-step end-step">
                <q-icon name="done_all" size="32px" />
                <div class="step-title">End</div>
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Legend -->
      <div class="col-12">
        <q-card flat bordered>
          <q-card-section>
            <div class="text-h6 q-mb-md">Legend</div>
            <div class="row q-col-gutter-md">
              <div class="col-12 col-md-3">
                <q-chip color="primary" text-color="white" icon="description">
                  RIS - Requisition and Issue Slip
                </q-chip>
              </div>
              <div class="col-12 col-md-3">
                <q-chip color="green" text-color="white" icon="receipt">
                  RSMI - Report of Supplies/Materials Issued
                </q-chip>
              </div>
              <div class="col-12 col-md-3">
                <q-chip color="blue" text-color="white" icon="swap_horiz">
                  PTR - Property Transfer Report
                </q-chip>
              </div>
              <div class="col-12 col-md-3">
                <q-chip color="orange" text-color="white" icon="keyboard_return">
                  PRS - Property Return Slip
                </q-chip>
              </div>
              <div class="col-12 col-md-3">
                <q-chip color="purple" text-color="white" icon="inventory_2">
                  ICS - Inventory Custodian Slip
                </q-chip>
              </div>
              <div class="col-12 col-md-3">
                <q-chip color="indigo" text-color="white" icon="assignment">
                  PAR - Property Acknowledgement Receipt
                </q-chip>
              </div>
              <div class="col-12 col-md-3">
                <q-chip color="teal" text-color="white" icon="description">
                  IAR - Inspection and Acceptance Report
                </q-chip>
              </div>
              <div class="col-12 col-md-3">
                <q-chip color="cyan" text-color="white" icon="shopping_cart">
                  PR - Purchase Request
                </q-chip>
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Process Steps Detail -->
      <div class="col-12">
        <q-card flat bordered>
          <q-card-section>
            <div class="text-h6 q-mb-md">Process Steps Detail</div>
            <q-timeline color="primary">
              <q-timeline-entry
                v-for="(step, index) in processSteps"
                :key="index"
                :title="step.title"
                :subtitle="step.subtitle"
                :icon="step.icon"
                :color="step.color"
              >
                <div>{{ step.description }}</div>
                <q-btn
                  v-if="step.route"
                  :label="'Go to ' + step.title"
                  color="primary"
                  size="sm"
                  class="q-mt-sm"
                  @click="navigateTo(step.route)"
                />
              </q-timeline-entry>
            </q-timeline>
          </q-card-section>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { useRouter } from 'vue-router';

const router = useRouter();

const processSteps = [
  {
    title: 'RIS Submission',
    subtitle: 'End User / Department',
    icon: 'description',
    color: 'primary',
    description: 'Prepare Requisition and Issue Slip (RIS) along with Project Proposal using APP-CSF or PPMP format.',
    route: 'RisSubmit'
  },
  {
    title: 'SPMU Review',
    subtitle: 'Supply and Property Management Unit',
    icon: 'rate_review',
    color: 'secondary',
    description: 'SPMU Head reviews and validates the request. May approve, reject, or request modifications.',
    route: 'SpmuRequestReceive'
  },
  {
    title: 'PR Creation',
    subtitle: 'Procurement',
    icon: 'shopping_cart',
    color: 'cyan',
    description: 'Purchase Request is created and goes through approval workflow (VPAA, President).',
    route: 'PrApprovalWorkflow'
  },
  {
    title: 'IAR Inspection',
    subtitle: 'Inspection Team',
    icon: 'assignment_turned_in',
    color: 'teal',
    description: 'Items are inspected upon delivery. Inspection and Acceptance Report (IAR) is prepared.',
    route: 'IarInspection'
  },
  {
    title: 'Item Issuance',
    subtitle: 'SPMU',
    icon: 'inventory',
    color: 'green',
    description: 'Items are issued to end user. RSMI, ICS, or PAR is prepared and signed.',
    route: 'InventoryIssuanceManagement'
  },
  {
    title: 'Property Action Decision',
    subtitle: 'End User',
    icon: 'help',
    color: 'orange',
    description: 'After receiving items, determine next action: Transfer (PTR), Return (PRS), or None.',
    route: 'PropertyActionDecision'
  },
  {
    title: 'Property Transfer (PTR)',
    subtitle: 'Optional - If Transfer',
    icon: 'swap_horiz',
    color: 'blue',
    description: 'Prepare Property Transfer Report when transferring items between offices or persons.',
    route: 'PropertyTransfer'
  },
  {
    title: 'Property Return (PRS)',
    subtitle: 'Optional - If Return',
    icon: 'keyboard_return',
    color: 'orange',
    description: 'Prepare Property Return Slip for disposal, repair, or returning items.',
    route: 'PropertyReturn'
  }
];

function navigateTo(routeName) {
  router.push({ name: routeName });
}
</script>

<style scoped>
.flowchart-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 20px;
  background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
  border-radius: 8px;
}

.flow-step {
  background: white;
  border: 2px solid #027be3;
  border-radius: 8px;
  padding: 20px;
  min-width: 300px;
  text-align: center;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
  transition: all 0.3s ease;
  cursor: pointer;
}

.flow-step:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 12px rgba(0, 0, 0, 0.15);
}

.flow-step.start-step {
  background: #4caf50;
  color: white;
  border-color: #4caf50;
}

.flow-step.end-step {
  background: #f44336;
  color: white;
  border-color: #f44336;
}

.flow-decision {
  background: #ff9800;
  color: white;
  border: 2px solid #ff9800;
  border-radius: 50%;
  width: 150px;
  height: 150px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.decision-branches {
  display: flex;
  justify-content: space-around;
  width: 100%;
  max-width: 900px;
  margin-top: 20px;
}

.branch {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.branch-label {
  background: #2196f3;
  color: white;
  padding: 8px 16px;
  border-radius: 20px;
  font-weight: bold;
  margin-bottom: 10px;
}

.small-step {
  min-width: 200px;
  padding: 15px;
}

.flow-arrow {
  font-size: 48px;
  color: #027be3;
  margin: 10px 0;
}

.flow-arrow-small {
  font-size: 32px;
  color: #027be3;
  margin: 5px 0;
}

.step-title {
  font-size: 16px;
  font-weight: bold;
  margin-top: 10px;
}

.step-subtitle {
  font-size: 12px;
  color: #666;
  margin-top: 5px;
}
</style>
