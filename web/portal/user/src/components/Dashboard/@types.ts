export interface DashboardData {
  userName: string;
  userLastName: string;
  email: string;
  outgoingDdi: string;
  extension: string;
  terminal: string;
}

export interface LastMonthCalls {
  inbound: number;
  outbound: number;
  total: number;
}

export interface LastCall {
  startTime: string;
  caller: string;
  callee: string;
  duration: number;
}
