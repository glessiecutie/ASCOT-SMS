import api from 'src/boot/axios';

export async function getAuditLogs() {
  return api.get('/audit-logs');
}
