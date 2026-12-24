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
import BusinessIcon from '@mui/icons-material/Business';
import PeopleIcon from '@mui/icons-material/People';
import PhoneInTalkIcon from '@mui/icons-material/PhoneInTalk';
import WorkIcon from '@mui/icons-material/Work';
import { useEffect, useState } from 'react';
import { useStoreActions, useStoreState } from 'store';

import { ActiveCalls, DashboardData } from './@types';

const [PRIMARY, SECONDARY] = dashboardColors;

const average = (total: number, count: number): number => {
  if (!count) {
    return 0;
  }

  return Math.round((total / count) * 10) / 10;
};

const PolledActiveCalls = ({
  children,
}: {
  children: (activeCalls: ActiveCalls | null) => JSX.Element;
}): JSX.Element => children(usePolledGet<ActiveCalls>('/my/active_calls'));

const Dashboard = (): JSX.Element | null => {
  const [data, setData] = useState<DashboardData | null>(null);
  const apiGet = useStoreActions((store) => store.api.get);
  const aboutMe = useStoreState((state) => state.clientSession.aboutMe.profile);
  const [, cancelToken] = useCancelToken();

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

  const { admin } = data;
  const canReadActiveCalls =
    !aboutMe.restricted ||
    aboutMe.acls.some((acl) => acl.iden === '_ActiveCalls' && acl.read);

  const renderGrid = (activeCalls: ActiveCalls | null) => (
    <DashboardGrid>
      {canReadActiveCalls && (
        <KpiCard
          testId='kpi-active-calls'
          Icon={PhoneInTalkIcon}
          label={_('Active call', { count: 2 })}
          value={activeCalls?.total}
          link={{
            to: '/platform/active_calls',
            label: _('Go to Active Calls'),
          }}
        />
      )}
      <KpiCard
        testId='kpi-brands'
        Icon={BusinessIcon}
        label={_('Brand', { count: 2 })}
        value={data.brandNumber}
        link={{ to: '/platform/brands', label: _('Go to brands') }}
      />
      <KpiCard
        testId='kpi-clients'
        Icon={WorkIcon}
        label={_('Client', { count: 2 })}
        value={data.clientNumber}
      />
      <KpiCard
        testId='kpi-users'
        Icon={PeopleIcon}
        label={_('User', { count: 2 })}
        value={data.userNumber}
      />

      <TablePanel
        testId='latest'
        span={8}
        title={_('Last added brands')}
        link={{ to: '/platform/brands', label: _('View all') }}
        columns={[
          _('Name'),
          _('TIN'),
          _('SIP domain', { count: 1 }),
          _('Max Calls'),
        ]}
        rows={data.recentActivity.map((brand) => [
          brand.name,
          brand.nif,
          brand.sipDomain,
          brand.maxCalls,
        ])}
      />
      {canReadActiveCalls && (
        <Panel
          title={_('Active call', { count: 2 })}
          span={4}
          testId='calls-by-direction'
        >
          {activeCalls && (
            <DonutChart
              total={activeCalls.total}
              caption={_('Total')}
              segments={[
                {
                  key: 'outbound',
                  color: PRIMARY,
                  label: _('Outbound'),
                  value: activeCalls.outbound,
                },
                {
                  key: 'inbound',
                  color: SECONDARY,
                  label: _('Inbound'),
                  value: activeCalls.inbound,
                },
              ]}
            />
          )}
        </Panel>
      )}

      <Panel title={_('Clients by type')} span={4} testId='clients-by-type'>
        <BarChart
          bars={[
            {
              key: 'vpbx',
              label: _('Virtual PBX', { count: 2 }),
              value: data.vpbxNumber,
            },
            {
              key: 'residential',
              label: _('Residential', { count: 2 }),
              value: data.residentialNumber,
            },
            {
              key: 'retail',
              label: _('Retail', { count: 2 }),
              value: data.retailNumber,
            },
            {
              key: 'wholesale',
              label: _('Wholesale', { count: 2 }),
              value: data.wholesaleNumber,
            },
          ]}
        />
      </Panel>
      <Panel title={_('Operator information')} span={4} testId='information'>
        <InfoList
          rows={[
            { key: 'username', label: _('Iden'), value: admin.username },
            { key: 'name', label: _('Name'), value: admin.name },
            { key: 'lastname', label: _('Lastname'), value: admin.lastname },
            { key: 'email', label: _('Email'), value: admin.email },
          ]}
        />
      </Panel>

      <Panel title={_('Platform averages')} span={4} testId='averages'>
        <InfoList
          rows={[
            {
              key: 'clientsPerBrand',
              label: _('Clients per brand'),
              value: average(data.clientNumber, data.brandNumber),
            },
            {
              key: 'usersPerVpbxClient',
              label: _('Users per vPBX client'),
              value: average(data.userNumber, data.vpbxNumber),
            },
          ]}
        />
      </Panel>

      <DocumentationLink href='/doc/${language}/administration_portal/platform/index.html' />
    </DashboardGrid>
  );

  return canReadActiveCalls ? (
    <PolledActiveCalls>{renderGrid}</PolledActiveCalls>
  ) : (
    renderGrid(null)
  );
};

export default Dashboard;
