export interface ActiveCalls {
  inbound: number;
  outbound: number;
  total: number;
}

export type ClientType = 'vpbx' | 'residential' | 'retail' | 'wholesale';

export interface RegistrationSummary {
  active: number;
  total: number;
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
  vpbxNum: number;
  residentialNum: number;
  retailNum: number;
  wholesaleNum: number;
}
