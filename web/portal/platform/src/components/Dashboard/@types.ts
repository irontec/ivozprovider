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
  vpbxNumber: number;
  residentialNumber: number;
  retailNumber: number;
  wholesaleNumber: number;
}
