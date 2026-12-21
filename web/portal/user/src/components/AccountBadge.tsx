import Badge from '@mui/material/Badge';
import { styled } from '@mui/material/styles';
import { ReactNode } from 'react';

const StyledBadge = styled(Badge)(({ theme }) => ({
  '& .MuiBadge-badge': {
    boxShadow: `0 0 0 2px ${theme.palette.background.paper}`,
    '&::after': {
      position: 'absolute',
      top: 0,
      left: 0,
      width: '100%',
      height: '100%',
      borderRadius: '50%',
      animation: 'ripple 1.2s infinite ease-in-out',
      border: '1px solid currentColor',
      content: '""',
    },
  },
  '@keyframes ripple': {
    '0%': {
      transform: 'scale(.8)',
      opacity: 1,
    },
    '100%': {
      transform: 'scale(2.4)',
      opacity: 0,
    },
  },
}));

type AccountBadgeColor = 'success' | 'error' | 'warning' | 'info';

interface AccountBadgeProps {
  color?: AccountBadgeColor;
  children: ReactNode;
}

export default function AccountBadge(props: AccountBadgeProps): JSX.Element {
  const { color, children } = props;

  if (!color) {
    return <>{children}</>;
  }

  return (
    <StyledBadge
      overlap='circular'
      anchorOrigin={{ vertical: 'bottom', horizontal: 'right' }}
      variant='dot'
      color={color}
    >
      {children}
    </StyledBadge>
  );
}
