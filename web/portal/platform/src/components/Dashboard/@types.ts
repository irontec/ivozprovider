export interface ActiveCalls {
  inbound: number;
  outbound: number;
  total: number;
}

export interface DashboardData {
  admin: {
    username: string;
    name: string;
    lastname: string;
    email: string;
  };
  recentActivity: {
    id: number;
    name: string;
    nif: string;
    sipDomain: string;
    maxCalls: number;
  }[];
  brandNumber: number;
  clientNumber: number;
  userNumber: number;
  clientsByType: {
    vpbx: number;
    residential: number;
    retail: number;
    wholesale: number;
  };
}
