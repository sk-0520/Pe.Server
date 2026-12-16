import React from "react";

export interface DefaultPageProps {
	children?: React.ReactNode;
}

const DefaultPage = (props: DefaultPageProps) => {
	const { children } = props;

	return (
		<>
			{children}
		</>
	);
};

export default DefaultPage;
