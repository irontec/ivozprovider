import {
  DashboardGrid,
  DocumentationLink,
  InfoList,
  KpiCard,
  Panel,
  TablePanel,
  usePolledGet,
} from '@irontec/ivoz-ui/components/Dashboard/widgets';
import useCancelToken from '@irontec/ivoz-ui/hooks/useCancelToken';
import _ from '@irontec/ivoz-ui/services/translations/translate';
import { useEffect, useState } from 'react';
import { useStoreActions, useStoreState } from 'store';

import { ActiveCalls, DashboardData } from './@types';
import ChannelUsagePanel from './ChannelUsagePanel';
import { residential, retail, vpbx, wholesale } from './variants';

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

  const variant = (() => {
    if (aboutMe.wholesale) {
      return wholesale;
    }
    if (aboutMe.residential) {
      return residential;
    }
    if (aboutMe.retail) {
      return retail;
    }

    if (aboutMe.vpbx) {
      return vpbx;
    }

    return null;
  })();

  if (!variant) {
    return null;
  }

  const canReadActiveCalls =
    !aboutMe.restricted ||
    aboutMe.acls.some((acl) => acl.iden === '_ActiveCalls' && acl.read);
  const canReadChannelUsages =
    !aboutMe.restricted ||
    aboutMe.acls.some((acl) => acl.iden === 'ChannelUsages' && acl.read);

  const renderGrid = (activeCalls?: ActiveCalls | null) => {
    const { kpis, latest, documentation } = variant(data, activeCalls);

    return (
      <DashboardGrid>
        {kpis.map((kpi) => (
          <KpiCard key={kpi.testId} {...kpi} span={12 / kpis.length} />
        ))}
        {canReadChannelUsages && <ChannelUsagePanel />}
        <TablePanel {...latest} span={8} testId='latest' />
        <Panel title={_('Client information')} span={4} testId='information'>
          <InfoList
            rows={[
              { key: 'name', label: _('Name'), value: data.client?.name },
              { key: 'nif', label: _('NIF'), value: data.client?.nif },
              {
                key: 'postalCode',
                label: _('Postal code'),
                value: data.client?.postalCode,
              },
              {
                key: 'domainUsers',
                label: _('Domain Users'),
                value: data.client?.domainUsers,
              },
              {
                key: 'maxCalls',
                label: _('Max calls'),
                value: data.client?.maxCalls,
              },
            ]}
          />
        </Panel>
        <DocumentationLink href={documentation} />
      </DashboardGrid>
    );
  };

  return canReadActiveCalls ? (
    <PolledActiveCalls>{renderGrid}</PolledActiveCalls>
  ) : (
    renderGrid()
  );
};

export default Dashboard;
