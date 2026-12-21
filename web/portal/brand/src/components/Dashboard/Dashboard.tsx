import {
  BarChart,
  dashboardColors,
  DashboardGrid,
  DocumentationLink,
  DonutChart,
  InfoList,
  KpiCard,
  Panel,
  TablePanel,
  usePolledGet,
} from '@irontec/ivoz-ui/components/Dashboard/widgets';
import useCancelToken from '@irontec/ivoz-ui/hooks/useCancelToken';
import _ from '@irontec/ivoz-ui/services/translations/translate';
import DialpadIcon from '@mui/icons-material/Dialpad';
import PhoneInTalkIcon from '@mui/icons-material/PhoneInTalk';
import RouteIcon from '@mui/icons-material/Route';
import WorkIcon from '@mui/icons-material/Work';
import { ReactNode, useEffect, useState } from 'react';
import { useStoreActions, useStoreState } from 'store';

import {
  ActiveCalls,
  ClientType,
  DashboardData,
  RegistrationSummary,
} from './@types';

const [PRIMARY, SECONDARY] = dashboardColors;

const NO_ACTIVE_CALLS: ActiveCalls = { total: 0, inbound: 0, outbound: 0 };

const Dashboard = (): JSX.Element | null => {
  const [data, setData] = useState<DashboardData | null>(null);
  const apiGet = useStoreActions((store) => store.api.get);
  const aboutMe = useStoreState((state) => state.clientSession.aboutMe.profile);
  const [, cancelToken] = useCancelToken();
  const activeCalls =
    usePolledGet<ActiveCalls>('/my/active_calls') ?? NO_ACTIVE_CALLS;
  const devices = usePolledGet<RegistrationSummary>('/my/registration_summary');

  useEffect(() => {
    apiGet({
      path: '/my/dashboard',
      params: {},
      cancelToken: cancelToken,
      successCallback: async (response) => {
        setData(response as DashboardData);
      },
    });
  }, [apiGet, cancelToken]);

  if (!data || !aboutMe) {
    return null;
  }

  const { brand } = data;
  const clientTypes: { key: ClientType; label: ReactNode; value: number }[] = [
    { key: 'vpbx', label: _('Virtual PBX', { count: 2 }), value: data.vpbxNum },
    {
      key: 'residential',
      label: _('Residential', { count: 2 }),
      value: data.residentialNum,
    },
    { key: 'retail', label: _('Retail', { count: 2 }), value: data.retailNum },
    {
      key: 'wholesale',
      label: _('Wholesale', { count: 2 }),
      value: data.wholesaleNum,
    },
  ];

  // Types the brand does not offer are only listed if some client has them
  const visibleClientTypes = clientTypes.filter(({ key, value }) => {
    if (value > 0) {
      return true;
    }

    return aboutMe.features.includes(key);
  });

  return (
    <DashboardGrid>
      <KpiCard
        testId='kpi-active-calls'
        Icon={PhoneInTalkIcon}
        label={_('Active call', { count: 2 })}
        value={activeCalls.total}
        link={{ to: '/brand/active_calls', label: _('Go to Active Calls') }}
        detail={_('{{outbound}} outbound · {{inbound}} inbound', {
          outbound: activeCalls.outbound,
          inbound: activeCalls.inbound,
        })}
      />
      <KpiCard
        testId='kpi-clients'
        Icon={WorkIcon}
        label={_('Client', { count: 2 })}
        value={data.clientNum}
      />
      <KpiCard
        testId='kpi-ddis'
        Icon={DialpadIcon}
        label={_('DDI', { count: 2 })}
        value={data.ddiNum}
        link={{ to: '/brand/ddis', label: _('Go to DDIs') }}
      />
      <KpiCard
        testId='kpi-carriers'
        Icon={RouteIcon}
        label={_('Carrier', { count: 2 })}
        value={data.carrierNum}
        link={{ to: '/brand/carriers', label: _('Go to Carriers') }}
      />

      <TablePanel
        testId='latest'
        span={8}
        title={_('Last added clients')}
        columns={[_('Name'), _('Type'), _('SIP domain'), _('Max calls')]}
        rows={data.recentActivity.map((client) => [
          client.name,
          client.type,
          client.domainUsers,
          client.maxCalls,
        ])}
      />
      <Panel title={_('Registered devices')} span={4} testId='devices'>
        {devices && (
          <DonutChart
            total={devices.active}
            caption={_('of {{total}}', { total: devices.total })}
            segments={[
              {
                key: 'registered',
                color: PRIMARY,
                label: _('Registered'),
                value: devices.active,
              },
              {
                key: 'not-registered',
                color: SECONDARY,
                label: _('Not registered'),
                value: devices.total - devices.active,
              },
            ]}
          />
        )}
      </Panel>

      <Panel title={_('Clients by type')} span={4} testId='clients-by-type'>
        <BarChart bars={visibleClientTypes} />
      </Panel>
      <Panel title={_('Brand information')} span={8} testId='information'>
        <InfoList
          rows={[
            { key: 'name', label: _('Name'), value: brand.name },
            { key: 'nif', label: _('TIN'), value: brand.nif },
            {
              key: 'postalCode',
              label: _('Postal code'),
              value: brand.postalCode,
            },
            {
              key: 'sipDomain',
              label: _('SIP domain'),
              value: brand.sipDomain,
            },
            { key: 'maxCalls', label: _('Max calls'), value: brand.maxCalls },
          ]}
        />
      </Panel>

      <DocumentationLink href='/doc/${language}/administration_portal/brand/index.html' />
    </DashboardGrid>
  );
};

export default Dashboard;
