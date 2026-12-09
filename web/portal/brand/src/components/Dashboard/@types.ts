export interface ActiveCalls {
  inbound: number;
  outbound: number;
  total: number;
}

export interface RegistrationSummary {
  active: number;
  total: number;
}

export interface ClientsByType {
  vpbx: number;
  residential: number;
  retail: number;
  wholesale: number;
}

export interface DashboardData {
  brand: {
    id: number;
    name: string;
    nif: string;
    postalCode: string;
    sipDomain: string;
    maxCalls: number;
  };
  recentActivity: {
    name: string;
    type: string;
    domainUsers: string;
    maxCalls: number;
  }[];
  clientNum: number;
  ddiNum: number;
  carrierNum: number;
  clientsByType: ClientsByType;
}
