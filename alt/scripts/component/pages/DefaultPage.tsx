import { Box, Typography } from "@mui/material";
import { Component, ReactNode } from "react";
import { Title } from "../default/Title";
import { Navigator } from "../default/Navigator";

export interface DefaultPageProps {
	children?: ReactNode;
}

const DefaultPage = (props: DefaultPageProps) => {
	const { children } = props;

	const rawTitleElement = document.getElementsByTagName("title");
	if (rawTitleElement.length === 0) {
		throw new Error("Title element not found");
	}
	const title = rawTitleElement[0].dataset.title;

	return (
		<Box>
			<Title title={title} />
			<Navigator />
			<>
			{children}
			</>
		</Box>
	);
};

export default DefaultPage;
