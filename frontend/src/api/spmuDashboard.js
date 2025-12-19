// API for SPMU dashboard counts
import { api } from 'src/boot/axios';

export async function getSpmuDashboardCounts() {
  return api.get('/spmu/dashboard-counts');
}
