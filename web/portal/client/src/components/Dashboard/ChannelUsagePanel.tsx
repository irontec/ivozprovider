import {
  dashboardColors,
  Panel,
} from '@irontec/ivoz-ui/components/Dashboard/widgets';
import _ from '@irontec/ivoz-ui/services/translations/translate';
import { useTheme } from '@mui/material';
import { LineChart } from '@mui/x-charts/LineChart';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import aggregatePoints from '../ChannelUsage/aggregatePoints';
import { DAY_MS, timestampFormatter } from '../ChannelUsage/dateTime';
import useChannelUsagePoints from '../ChannelUsage/useChannelUsagePoints';

const [, AVERAGE] = dashboardColors;
const LIMIT = '#f44336';

const ChannelUsagePanel = (): JSX.Element => {
  // The chart needs a real color value, not a CSS variable
  const PEAK = useTheme().palette.primary.main;
  // The chart legend takes plain strings, which _() does not return
  const { t } = useTranslation();
  const range = useMemo(
    () => ({ from: new Date(Date.now() - DAY_MS), to: new Date() }),
    []
  );
  const { loading, failed, points } = useChannelUsagePoints(range);
  const chartPoints = aggregatePoints(points, DAY_MS);
  const formatTime = timestampFormatter(DAY_MS);
  const limit = chartPoints[chartPoints.length - 1]?.maxCallsCompany ?? 0;
  const legend = [
    { key: 'peak', label: t('Max usage'), color: PEAK },
    { key: 'average', label: t('Average usage'), color: AVERAGE },
    { key: 'limit', label: `${t('Channel limit')} (${limit})`, color: LIMIT },
  ];

  const message = (() => {
    if (loading) {
      return _('Loading');
    }
    if (failed) {
      return _('Channel usage data could not be loaded');
    }
    if (chartPoints.length === 0) {
      return _('There is no data for the selected period');
    }

    return null;
  })();

  return (
    <Panel
      title={_('Channel usage, last 24 hours')}
      link={{ to: '/client/channel_usages', label: _('View detail') }}
      testId='channel-usage'
    >
      {message ? (
        <div className='empty'>{message}</div>
      ) : (
        <div style={{ padding: '8px 16px 12px' }}>
          <LineChart
            height={240}
            margin={{ top: 10, right: 8, bottom: 0, left: 40 }}
            slotProps={{ legend: { hidden: true } }}
            xAxis={[
              {
                data: chartPoints.map(({ timestamp }) => timestamp),
                scaleType: 'time',
                valueFormatter: (value: Date) => formatTime(value),
              },
            ]}
            series={[
              {
                id: 'peak',
                label: t('Max usage'),
                data: chartPoints.map(({ peak }) => peak),
                color: PEAK,
                area: true,
                curve: 'monotoneX',
                showMark: false,
              },
              {
                id: 'average',
                label: t('Average usage'),
                data: chartPoints.map(({ avgUsage }) => avgUsage),
                color: AVERAGE,
                curve: 'monotoneX',
                showMark: false,
              },
              {
                id: 'limit',
                label: t('Channel limit'),
                data: chartPoints.map(({ maxCallsCompany }) => maxCallsCompany),
                color: LIMIT,
                curve: 'stepAfter',
                showMark: false,
              },
            ]}
            sx={{
              '& .MuiAreaElement-series-peak': {
                fill: 'url(#channel-usage-fill)',
              },
              '& .MuiLineElement-series-limit': {
                strokeDasharray: '6 4',
                strokeWidth: 3,
              },
            }}
          >
            <defs>
              <linearGradient
                id='channel-usage-fill'
                x1='0'
                y1='0'
                x2='0'
                y2='1'
              >
                <stop offset='0' stopColor={PEAK} stopOpacity={0.3} />
                <stop offset='1' stopColor={PEAK} stopOpacity={0} />
              </linearGradient>
            </defs>
          </LineChart>
          <div
            style={{
              display: 'flex',
              flexWrap: 'wrap',
              gap: 16,
              fontSize: 14,
              marginTop: 20,
            }}
          >
            {legend.map(({ key, label, color }) => (
              <span
                key={key}
                style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}
              >
                <span
                  style={{
                    width: 8,
                    height: 8,
                    borderRadius: '50%',
                    background: color,
                  }}
                />
                {label}
              </span>
            ))}
          </div>
        </div>
      )}
    </Panel>
  );
};

export default ChannelUsagePanel;
