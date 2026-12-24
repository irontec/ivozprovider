import {
  dashboardColors,
  DashboardGrid,
  DocumentationLink,
  DonutChart,
  InfoList,
  KpiCard,
  Panel,
  TablePanel,
} from '@irontec/ivoz-ui/components/Dashboard/widgets';
import useCancelToken from '@irontec/ivoz-ui/hooks/useCancelToken';
import _ from '@irontec/ivoz-ui/services/translations/translate';
import CallMadeIcon from '@mui/icons-material/CallMade';
import CallReceivedIcon from '@mui/icons-material/CallReceived';
import PhoneForwardedIcon from '@mui/icons-material/PhoneForwarded';
import { useEffect, useState } from 'react';
import { useStoreActions } from 'store';

import { DashboardData, LastCall, LastMonthCalls } from './@types';

const [PRIMARY, SECONDARY] = dashboardColors;

const Dashboard = (): JSX.Element | null => {
  const [data, setData] = useState<DashboardData | null>(null);
  const [lastMonthCalls, setLastMonthCalls] = useState<LastMonthCalls | null>(
    null
  );
  const [lastCalls, setLastCalls] = useState<LastCall[]>([]);
  const [callForwards, setCallForwards] = useState<number | null>(null);

  const apiGet = useStoreActions((store) => store.api.get);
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

    apiGet({
      path: '/my/last_month_calls',
      params: {},
      cancelToken: cancelToken,
      successCallback: async (response) => {
        setLastMonthCalls(response as LastMonthCalls);
      },
    });

    apiGet({
      path: '/my/call_forward_settings',
      params: {},
      cancelToken: cancelToken,
      successCallback: async (response) => {
        setCallForwards((response as unknown[]).length);
      },
    });

    apiGet({
      path: '/my/call_history?_itemsPerPage=4&_page=1&_pagination=true',
      params: {},
      cancelToken: cancelToken,
      successCallback: async (response) => {
        setLastCalls(response as LastCall[]);
      },
    });
  }, [apiGet, cancelToken]);

  if (!data || !lastMonthCalls) {
    return null;
  }

  const calls = { to: '/user/my/call_history', label: _('Go to Calls') };

  return (
    <DashboardGrid>
      <KpiCard
        testId='kpi-inbound'
        span={4}
        Icon={CallReceivedIcon}
        label={_('Inbound Call', { count: 2 })}
        value={lastMonthCalls.inbound}
        link={calls}
        detail={_('Last month')}
      />
      <KpiCard
        testId='kpi-outbound'
        span={4}
        Icon={CallMadeIcon}
        label={_('Outbound Call', { count: 2 })}
        value={lastMonthCalls.outbound}
        link={calls}
        detail={_('Last month')}
      />
      <KpiCard
        testId='kpi-call-forwards'
        span={4}
        Icon={PhoneForwardedIcon}
        label={_('Call forward setting', { count: 2 })}
        value={callForwards}
        link={{
          to: '/user/my/call_forward_settings',
          label: _('Go to Call Forward Setting'),
        }}
      />

      <Panel title={_('User information')} span={8} testId='information'>
        <InfoList
          rows={[
            {
              key: 'name',
              label: _('Name'),
              value: [data.userName, data.userLastName]
                .filter(Boolean)
                .join(' '),
            },
            {
              key: 'extension',
              label: _('Extension'),
              value: data.extension,
            },
            { key: 'terminal', label: _('Terminal'), value: data.terminal },
            { key: 'email', label: _('Email'), value: data.email },
            {
              key: 'outgoingDdi',
              label: _('Outbound DDI'),
              value: data.outgoingDdi,
            },
          ]}
        />
      </Panel>

      <Panel
        title={_('Calls in the last month')}
        span={4}
        testId='calls-by-direction'
      >
        <DonutChart
          total={lastMonthCalls.total}
          caption={_('Total')}
          segments={[
            {
              key: 'outbound',
              color: PRIMARY,
              label: _('Outbound'),
              value: lastMonthCalls.outbound,
            },
            {
              key: 'inbound',
              color: SECONDARY,
              label: _('Inbound'),
              value: lastMonthCalls.inbound,
            },
          ]}
        />
      </Panel>
      <TablePanel
        testId='latest'
        title={_('Last Calls')}
        link={{ to: calls.to, label: _('View all') }}
        columns={[_('Date'), _('Caller'), _('Callee'), _('Duration')]}
        rows={lastCalls.map((call) => [
          call.startTime,
          call.caller,
          call.callee,
          call.duration,
        ])}
      />

      <DocumentationLink href='/doc/${language}/user_portal/index.html' />
    </DashboardGrid>
  );
};

export default Dashboard;
