import styled from '@emotion/styled';

const ContainerStatus = styled('div')(() => {
  return {
    display: 'flex',
    flexDirection: 'column',
    alignItems: 'center',
    paddingLeft: '10px',
    paddingRight: '10px',
    '& > p': {
      margin: '0',
    },
  };
});

const StyledCompanyName = styled('h4')(() => {
  return {
    width: '100%',
    textAlign: 'center',
    borderBottom: 'solid 3px #dedede',
    margin: '0',
    color: '#558abb',
    fontSize: '20px',
  };
});

const StyledHorizontalLine = styled('p')(() => {
  return {
    width: '100%',
    backgroundColor: '#e5e5e5',
    marginBottom: '10px !important',
  };
});

const StatusItem = styled('li')(() => {
  return {
    listStyle: 'none',
    opacity: '0.8',
    '& .dot-anchor': {
      display: 'inline-block',
      width: '10px',
      height: '10px',
      marginLeft: '5px',
    },
  };
});

export { ContainerStatus, StatusItem, StyledCompanyName, StyledHorizontalLine };
