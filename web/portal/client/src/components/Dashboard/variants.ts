import { KpiCardProps } from '@irontec/ivoz-ui/components/Dashboard/widgets/KpiCard';
import _ from '@irontec/ivoz-ui/services/translations/translate';
import CallMadeIcon from '@mui/icons-material/CallMade';
import CallReceivedIcon from '@mui/icons-material/CallReceived';
import DevicesIcon from '@mui/icons-material/Devices';
import DialpadIcon from '@mui/icons-material/Dialpad';
import PeopleIcon from '@mui/icons-material/People';
import PhoneInTalkIcon from '@mui/icons-material/PhoneInTalk';
import TagIcon from '@mui/icons-material/Tag';
import VoicemailIcon from '@mui/icons-material/Voicemail';
import { ReactNode } from 'react';

import { ActiveCalls, DashboardData } from './@types';

export interface LatestTable {
  title: ReactNode;
  link: { to: string; label: ReactNode };
  columns: ReactNode[];
  rows: ReactNode[][];
}

export interface Variant {
  kpis: Omit<KpiCardProps, 'color' | 'span'>[];
  latest: LatestTable;
  documentation: string;
}

const DOC = '/doc/${language}/administration_portal/client';

const activeCallsKpi = (activeCalls: ActiveCalls | null) => ({
  testId: 'kpi-active-calls',
  Icon: PhoneInTalkIcon,
  label: _('Active call', { count: 2 }),
  value: activeCalls?.total,
  link: { to: '/client/active_calls', label: _('Go to Active Calls') },
});

const activeCallsWithDirection = (activeCalls: ActiveCalls | null) => ({
  ...activeCallsKpi(activeCalls),
  detail: activeCalls
    ? _('{{outbound}} outbound · {{inbound}} inbound', {
        outbound: activeCalls.outbound,
        inbound: activeCalls.inbound,
      })
    : undefined,
});

const directionKpis = (activeCalls: ActiveCalls | null) => [
  activeCallsKpi(activeCalls),
  {
    testId: 'kpi-inbound',
    Icon: CallReceivedIcon,
    label: _('Inbound Call', { count: 2 }),
    value: activeCalls?.inbound,
  },
  {
    testId: 'kpi-outbound',
    Icon: CallMadeIcon,
    label: _('Outbound Call', { count: 2 }),
    value: activeCalls?.outbound,
  },
];

const ddiKpi = (data: DashboardData) => ({
  testId: 'kpi-ddis',
  Icon: DialpadIcon,
  label: _('DDI', { count: 2 }),
  value: data.ddiNum,
  link: { to: '/client/ddis', label: _('Go to DDIs') },
});

const deviceColumns = () => [_('Name'), _('Description'), _('Outgoing DDI')];

export const wholesale = (
  data: DashboardData,
  activeCalls?: ActiveCalls | null
): Variant => ({
  kpis: activeCalls === undefined ? [] : directionKpis(activeCalls),
  latest: {
    title: _('Last Calls'),
    link: { to: '/client/billable_calls', label: _('View all') },
    columns: [_('Date'), _('Caller'), _('Callee'), _('Duration')],
    rows: (data.latestBillableCalls ?? []).map((call) => [
      call.startTime,
      call.caller,
      call.callee,
      call.duration,
    ]),
  },
  documentation: `${DOC}/wholesale/index.html`,
});

export const residential = (
  data: DashboardData,
  activeCalls?: ActiveCalls | null
): Variant => ({
  kpis: [
    ...(activeCalls === undefined
      ? []
      : [activeCallsWithDirection(activeCalls)]),
    {
      testId: 'kpi-residential-devices',
      Icon: DevicesIcon,
      label: _('Residential Device', { count: 2 }),
      value: data.residentialDeviceNum,
      link: {
        to: '/client/residential_devices',
        label: _('Go to Residential Devices'),
      },
    },
    {
      testId: 'kpi-voicemails',
      Icon: VoicemailIcon,
      label: _('Voice Mail', { count: 2 }),
      value: data.voiceMailNum,
      link: { to: '/client/voicemails', label: _('Go to Voice Mails') },
    },
    ddiKpi(data),
  ],
  latest: {
    title: _('Last added Residential Devices'),
    link: { to: '/client/residential_devices', label: _('View all') },
    columns: deviceColumns(),
    rows: (data.latestResidentialDevices ?? []).map((device) => [
      device.name,
      device.description,
      device.outgoingDdi,
    ]),
  },
  documentation: `${DOC}/residential/index.html`,
});

export const retail = (
  data: DashboardData,
  activeCalls?: ActiveCalls | null
): Variant => ({
  kpis: [
    ...(activeCalls === undefined
      ? []
      : [activeCallsWithDirection(activeCalls)]),
    {
      testId: 'kpi-retail-accounts',
      Icon: DevicesIcon,
      label: _('Retail Account', { count: 2 }),
      value: data.retailsAccountNum,
      link: {
        to: '/client/retail_accounts',
        label: _('Go to Retail Accounts'),
      },
    },
    ddiKpi(data),
  ],
  latest: {
    title: _('Last added Retail Accounts'),
    link: { to: '/client/retail_accounts', label: _('View all') },
    columns: deviceColumns(),
    rows: (data.latestRetailAccounts ?? []).map((account) => [
      account.name,
      account.description,
      account.outgoingDdi,
    ]),
  },
  documentation: `${DOC}/retail/index.html`,
});

export const vpbx = (
  data: DashboardData,
  activeCalls?: ActiveCalls | null
): Variant => ({
  kpis: [
    ...(activeCalls === undefined
      ? []
      : [activeCallsWithDirection(activeCalls)]),
    {
      testId: 'kpi-users',
      Icon: PeopleIcon,
      label: _('User', { count: 2 }),
      value: data.userNum,
      link: { to: '/client/users', label: _('Go to Users') },
    },
    {
      testId: 'kpi-extensions',
      Icon: TagIcon,
      label: _('Extension', { count: 2 }),
      value: data.extensionNum,
      link: { to: '/client/extensions', label: _('Go to Extensions') },
    },
    ddiKpi(data),
  ],
  latest: {
    title: _('Last added users'),
    link: { to: '/client/users', label: _('View all') },
    columns: [
      _('Name'),
      _('Last Name'),
      _('Extension', { count: 1 }),
      _('Outgoing DDI'),
    ],
    rows: (data.latestUsers ?? []).map((user) => [
      user.name,
      user.lastName,
      user.extension,
      user.outgoingDdi,
    ]),
  },
  documentation: `${DOC}/vpbx/index.html`,
});
